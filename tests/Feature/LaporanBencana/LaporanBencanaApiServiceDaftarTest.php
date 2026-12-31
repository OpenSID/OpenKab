<?php

declare(strict_types=1);

namespace Tests\Feature\LaporanBencana;

use App\Models\Setting;
use App\Services\LaporanBencanaApiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * FR-002/FR-013: `LaporanBencanaApiService::daftar()` MUST selalu mengirim
 * `status=diverifikasi` dan `kabupaten_id`, tidak pernah meminta `baru`.
 */
class LaporanBencanaApiServiceDaftarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.databaseGabunganUrl' => 'https://api.example.test', 'laporanbencana.cache_ttl' => 0]);
        Setting::query()->updateOrCreate(['key' => 'database_gabungan_api_key'], ['name' => 'API Key', 'value' => 'token-uji']);
        Cache::flush();
    }

    public function test_daftar_selalu_mengirim_status_diverifikasi_dan_kabupaten_id(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response(['data' => [], 'meta' => ['pagination' => ['total' => 0]]], 200),
        ]);

        (new LaporanBencanaApiService)->daftar(['kabupaten_id' => '3201']);

        Http::assertSent(function ($request) {
            $url = (string) $request->url();

            return str_contains($url, '/api/v1/laporan-bencana')
                && str_contains($url, 'status=diverifikasi')
                && str_contains($url, 'kabupaten_id=3201');
        });
    }

    public function test_daftar_mengembalikan_data_saat_api_sukses_dengan_item(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response([
                'data' => [[
                    'id' => 'lb_0001',
                    'jenis_bencana_kode' => 'banjir',
                    'status' => 'diverifikasi',
                ]],
                'meta' => ['pagination' => ['total' => 1]],
            ], 200),
        ]);

        $result = (new LaporanBencanaApiService)->daftar(['kabupaten_id' => '3201']);

        $this->assertTrue($result->isData());
        $this->assertSame('lb_0001', $result->first()['id']);
    }

    public function test_daftar_mengembalikan_empty_saat_api_sukses_tanpa_data(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response(['data' => [], 'meta' => ['pagination' => ['total' => 0]]], 200),
        ]);

        $result = (new LaporanBencanaApiService)->daftar(['kabupaten_id' => '3201']);

        $this->assertTrue($result->isEmpty());
    }

    public function test_daftar_mengembalikan_unavailable_saat_api_gagal(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response([], 503),
        ]);

        $result = (new LaporanBencanaApiService)->daftar(['kabupaten_id' => '3201']);

        $this->assertTrue($result->isUnavailable());
    }

    public function test_diperbarui_sejak_hanya_dikirim_bila_diberikan(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response(['data' => []], 200),
        ]);

        (new LaporanBencanaApiService)->daftar(['kabupaten_id' => '3201']);

        Http::assertSent(fn ($request) => ! str_contains((string) $request->url(), 'diperbarui_sejak'));
    }
}
