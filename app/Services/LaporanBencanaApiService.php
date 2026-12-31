<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LaporanBencanaReason;
use App\Enums\LaporanBencanaStatus;
use App\Models\Setting;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pintu tunggal seluruh pemanggilan API database gabungan
 * `/api/v1/laporan-bencana/*` (FR-001).
 *
 * Aturan yang WAJIB dipatuhi modul lain:
 * - tidak boleh memanggil `Http::` langsung ke endpoint ini;
 * - setiap method publik selalu mengembalikan `LaporanBencanaResult` dan
 *   TIDAK pernah melempar exception HTTP ke pemanggil;
 * - pesan teknis dari API hanya masuk log, tidak pernah sampai ke view
 *   (FR-010).
 *
 * Sengaja TIDAK extends `BaseApiService` — alasan yang sama persis dengan
 * `DataSpasialApiService` (lihat research.md R2): signature `array`-returning
 * dan flash `error_api` milik class itu tidak kompatibel dengan FR-010.
 *
 * Base URL dan token sama persis dengan `DataSpasialApiService` —
 * "OpenSID/database gabungan" dan "API Satu Data" adalah sistem yang sama
 * (research.md R1).
 */
class LaporanBencanaApiService
{
    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '' && $this->resolveToken() !== '';
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('app.databaseGabunganUrl', ''), '/');
    }

    public function resolveToken(): string
    {
        return (string) (Setting::where('key', 'database_gabungan_api_key')->first()?->value ?? '');
    }

    public function timeout(): int
    {
        $timeout = (int) config('laporanbencana.timeout', 10);

        return $timeout > 0 ? $timeout : 10;
    }

    public function cacheTtl(): int
    {
        return max(0, (int) config('laporanbencana.cache_ttl', 60));
    }

    public function endpoint(string $path = ''): string
    {
        $prefix = rtrim((string) config('laporanbencana.path_prefix', '/api/v1/laporan-bencana'), '/');

        return $path === '' ? $prefix : $prefix.'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function cacheKey(string $path, array $query = []): string
    {
        ksort($query);

        return (string) config('laporanbencana.cache_prefix', 'laporanbencana:get:')
            .ltrim($path, '/')
            .':'.md5((string) json_encode($query));
    }

    // -----------------------------------------------------------------------
    // Operasi baca (FR-002, FR-004, FR-005)
    // -----------------------------------------------------------------------

    /**
     * Daftar laporan bencana (FR-002/FR-003/FR-011), juga dipakai job
     * polling (FR-005) lewat parameter `diperbarui_sejak`.
     *
     * OpenKab MUST selalu mengirim `status=diverifikasi` dan `kabupaten_id`
     * (FR-002/FR-013) — dipaksa di sini, bukan diserahkan ke pemanggil.
     *
     * @param  array<string, mixed>  $filters  kabupaten_id (wajib), diperbarui_sejak, halaman, per_halaman
     */
    public function daftar(array $filters = []): LaporanBencanaResult
    {
        $query = array_filter(array_merge($filters, [
            'status' => LaporanBencanaStatus::Diverifikasi,
        ]), static fn ($value) => $value !== null && $value !== '');

        return $this->request('', $query);
    }

    /**
     * Detail satu laporan (FR-004). HTTP 404 MUST diperlakukan sebagai
     * "tidak ditemukan" (hasil `empty()`), BUKAN `unavailable` (lihat
     * kontrak §2) — pemanggil (controller) yang menerjemahkan `empty()`
     * pada method ini menjadi halaman 404.
     */
    public function detail(string $id): LaporanBencanaResult
    {
        return $this->request(rawurlencode($id), [], notFoundAsEmpty: true);
    }

    // -----------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $query
     */
    protected function request(string $path, array $query, bool $notFoundAsEmpty = false): LaporanBencanaResult
    {
        $fullPath = $this->endpoint($path);

        if (! $this->isConfigured()) {
            Log::warning('LaporanBencana: konfigurasi tidak lengkap', [
                'endpoint' => $fullPath,
                'has_base_url' => $this->baseUrl() !== '',
            ]);

            return LaporanBencanaResult::unavailable(LaporanBencanaReason::fromValue(LaporanBencanaReason::NotConfigured));
        }

        $cacheKey = $this->cacheKey($fullPath, $query);

        if ($this->cacheTtl() > 0) {
            $cached = $this->cacheStore()->get($cacheKey);

            if (is_array($cached)) {
                return LaporanBencanaResult::fromCachePayload($cached);
            }
        }

        try {
            $response = $this->httpClient()->get($this->baseUrl().$fullPath, $query);
        } catch (ConnectionException $exception) {
            return $this->logAndReturnUnavailable(
                LaporanBencanaReason::fromValue(
                    $this->isTimeout($exception) ? LaporanBencanaReason::Timeout : LaporanBencanaReason::ConnectionFailed
                ),
                $fullPath,
                0,
                $exception->getMessage()
            );
        } catch (\Throwable $exception) {
            return $this->logAndReturnUnavailable(
                LaporanBencanaReason::fromValue(LaporanBencanaReason::ConnectionFailed),
                $fullPath,
                0,
                $exception->getMessage()
            );
        }

        $result = $this->toResult($response, $fullPath, $notFoundAsEmpty);

        if (! $result->isUnavailable() && $this->cacheTtl() > 0) {
            $this->cacheStore()->put($cacheKey, $result->toCachePayload(), $this->cacheTtl());
        }

        return $result;
    }

    protected function httpClient(): PendingRequest
    {
        return Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$this->resolveToken(),
        ])->timeout($this->timeout());
    }

    protected function toResult(Response $response, string $path, bool $notFoundAsEmpty): LaporanBencanaResult
    {
        $status = $response->status();

        if ($response->successful()) {
            $payload = $response->json();
            $items = $this->extractItems($payload);
            $meta = $this->extractMeta($payload);

            return $items === []
                ? LaporanBencanaResult::empty($meta, $status)
                : LaporanBencanaResult::data($items, $meta, $status);
        }

        if ($status === 404 && $notFoundAsEmpty) {
            // Kontrak §2: laporan tidak ditemukan/bukan milik kabupaten aktif
            // -> "tidak ditemukan" biasa, bukan `unavailable`.
            return LaporanBencanaResult::empty([], $status);
        }

        $payload = $response->json();
        $message = is_array($payload) ? ($payload['message'] ?? $response->body()) : $response->body();

        $reason = LaporanBencanaReason::fromValue(match (true) {
            $status >= 500 => LaporanBencanaReason::ServiceUnavailable,
            default => LaporanBencanaReason::ClientError,
        });

        Log::warning('LaporanBencana: permintaan gagal', array_filter([
            'endpoint' => $path,
            'http_status' => $status,
            'reason' => $reason->value,
            'message' => $message,
        ], static fn ($value) => $value !== null));

        return LaporanBencanaResult::unavailable($reason, $status, is_string($message) ? $message : null);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function extractItems(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        $items = $payload['data'] ?? null;

        if ($items === null) {
            return [];
        }

        if (! array_is_list($items)) {
            return [$items];
        }

        return array_values(array_filter($items, 'is_array'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractMeta(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        return array_filter([
            'pagination' => is_array($payload['meta']['pagination'] ?? null) ? $payload['meta']['pagination'] : null,
        ], static fn ($value) => $value !== null);
    }

    protected function cacheStore(): Repository
    {
        $store = config('laporanbencana.cache_store');

        return Cache::store($store ?: null);
    }

    protected function logAndReturnUnavailable(
        LaporanBencanaReason $reason,
        string $path,
        int $status,
        ?string $message
    ): LaporanBencanaResult {
        Log::warning('LaporanBencana: permintaan tidak dapat dikirim', array_filter([
            'endpoint' => $path,
            'http_status' => $status,
            'reason' => $reason->value,
            'message' => $message,
        ], static fn ($value) => $value !== null));

        return LaporanBencanaResult::unavailable($reason, $status, $message);
    }

    protected function isTimeout(ConnectionException $exception): bool
    {
        return str_contains(strtolower($exception->getMessage()), 'timed out')
            || str_contains(strtolower($exception->getMessage()), 'timeout');
    }
}
