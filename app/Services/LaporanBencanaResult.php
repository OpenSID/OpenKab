<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LaporanBencanaReason;
use InvalidArgumentException;

/**
 * Hasil pemanggilan `LaporanBencanaApiService` (pola sama persis
 * `DataSpasialResult`, lihat research.md R2).
 *
 * Value object ini memaksa pemanggil memeriksa status (`isData()`/
 * `isEmpty()`/`isUnavailable()`), sehingga "belum ada laporan" (FR-002
 * Acceptance Scenario 4) tidak pernah tertukar dengan "data tidak dapat
 * diperoleh" (FR-010). `reason` adalah satu-satunya pembeda data vs empty
 * vs unavailable — tidak ada enum status terpisah (lebih sederhana dari
 * `DataSpasialStatus` karena slice ini hanya operasi baca sederhana).
 *
 * Immutable: seluruh properti readonly, dibangun lewat named constructor.
 */
final class LaporanBencanaResult
{
    /**
     * @param  array<int, array<string, mixed>>  $data  Daftar laporan (DTO array), lihat data-model.md
     * @param  array<string, mixed>  $meta  Berisi kunci `pagination` bila ada
     */
    private function __construct(
        public readonly array $data,
        public readonly array $meta,
        public readonly ?LaporanBencanaReason $reason,
        public readonly int $httpStatus,
        public readonly ?string $message,
    ) {
        $this->assertInvariants();
    }

    /**
     * Respons sukses berisi minimal satu item.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @param  array<string, mixed>  $meta
     */
    public static function data(array $data, array $meta = [], int $httpStatus = 200): self
    {
        return new self($data, $meta, null, $httpStatus, null);
    }

    /**
     * Respons sukses tanpa data (FR-002 Acceptance Scenario 4).
     *
     * @param  array<string, mixed>  $meta
     */
    public static function empty(array $meta = [], int $httpStatus = 200): self
    {
        return new self([], $meta, null, $httpStatus, null);
    }

    /**
     * Data tidak dapat diperoleh sementara (FR-010).
     */
    public static function unavailable(LaporanBencanaReason $reason, int $httpStatus = 0, ?string $message = null): self
    {
        return new self([], [], $reason, $httpStatus, $message);
    }

    public function isData(): bool
    {
        return $this->reason === null && $this->data !== [];
    }

    public function isEmpty(): bool
    {
        return $this->reason === null && $this->data === [];
    }

    public function isUnavailable(): bool
    {
        return $this->reason !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        return $this->data[0] ?? null;
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * @return array<string, mixed>
     */
    public function pagination(): array
    {
        return $this->meta['pagination'] ?? [];
    }

    /**
     * Pesan generik untuk pengguna akhir. Tidak pernah menyertakan pesan
     * teknis dari API (FR-010).
     */
    public function userMessage(): string
    {
        return LaporanBencanaReason::userMessage();
    }

    /**
     * Bentuk serializable untuk disimpan pada cache. Hasil `unavailable`
     * tidak pernah dibangun dari ini (lihat `LaporanBencanaApiService` —
     * outage tidak boleh "membeku" selama TTL, pola sama R8 DataSpasial).
     *
     * @return array<string, mixed>
     */
    public function toCachePayload(): array
    {
        return [
            'data' => $this->data,
            'meta' => $this->meta,
            'http_status' => $this->httpStatus,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromCachePayload(array $payload): self
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
        $httpStatus = (int) ($payload['http_status'] ?? 200);

        return $data === []
            ? self::empty($meta, $httpStatus)
            : self::data($data, $meta, $httpStatus);
    }

    /**
     * Konteks teknis untuk log backend. WAJIB tidak dirender ke view.
     *
     * @return array<string, mixed>
     */
    public function logContext(string $endpoint = ''): array
    {
        return array_filter([
            'endpoint' => $endpoint !== '' ? $endpoint : null,
            'reason' => $this->reason?->value,
            'http_status' => $this->httpStatus,
            'message' => $this->message,
        ], static fn ($value) => $value !== null);
    }

    /**
     * Jaga invariant object agar tidak dapat dibangun salah oleh pemanggil.
     */
    private function assertInvariants(): void
    {
        if ($this->reason === null && $this->data === [] && $this->message !== null) {
            throw new InvalidArgumentException(
                'LaporanBencanaResult tanpa reason tidak boleh memiliki message.'
            );
        }

        if ($this->reason !== null && $this->data !== []) {
            throw new InvalidArgumentException(
                'LaporanBencanaResult berstatus unavailable tidak boleh memiliki data.'
            );
        }
    }
}
