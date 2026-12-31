<?php

declare(strict_types=1);

namespace Tests\Feature\LaporanBencana;

use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * FR-004: halaman detail menampilkan seluruh kelompok field kontrak 04 §2
 * (identitas, dokumentasi, korban, kerusakan) + metadata lifecycle;
 * kelompok kosong tampil "belum diisi" (Acceptance Scenario 3); HTTP 404
 * tampil sebagai halaman tidak ditemukan, bukan `unavailable` (kontrak §2).
 */
class LaporanBencanaDetailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.databaseGabunganUrl' => 'https://api.example.test', 'laporanbencana.cache_ttl' => 0]);
        Setting::query()->updateOrCreate(['key' => 'database_gabungan_api_key'], ['name' => 'API Key', 'value' => 'token-uji']);
        Cache::flush();
        $this->actingAs(makeRole('bpbd', ['laporan-bencana-read']));
    }

    public function test_detail_menampilkan_identitas_dan_metadata_lifecycle(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana/lb_0001' => Http::response([
                'data' => [
                    'id' => 'lb_0001',
                    'jenis_bencana_kode' => 'banjir',
                    'waktu_kejadian' => '2026-12-30T14:00:00Z',
                    'lokasi' => ['desa' => 'Suka Maju', 'kecamatan' => 'Kec A', 'kabupaten' => 'Kab X'],
                    'deskripsi' => 'Banjir meluap setinggi 1 meter.',
                    'dokumentasi' => [['type' => 'foto', 'url' => 'https://contoh.test/foto1.jpg']],
                    'korban' => [['kategori' => 'mengungsi', 'usia' => 'dewasa', 'jenis_kelamin' => 'P', 'kelompok_rentan' => false]],
                    'kerusakan' => [],
                    'status' => 'diverifikasi',
                    'diverifikasi_oleh' => 'Kades Suka Maju',
                    'diverifikasi_pada' => '2026-12-30T15:30:00Z',
                ],
            ], 200),
        ]);

        $this->get('/laporan-bencana/lb_0001')
            ->assertOk()
            ->assertSee('banjir')
            ->assertSee('Suka Maju')
            ->assertSee('Kades Suka Maju');
    }

    public function test_kelompok_kosong_tampil_belum_diisi(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana/lb_0001' => Http::response([
                'data' => [
                    'id' => 'lb_0001',
                    'jenis_bencana_kode' => 'banjir',
                    'kerusakan' => [],
                    'korban' => [],
                    'status' => 'diverifikasi',
                ],
            ], 200),
        ]);

        $this->get('/laporan-bencana/lb_0001')
            ->assertOk()
            ->assertSee('belum diisi');
    }

    public function test_laporan_tidak_ditemukan_tampil_404_bukan_unavailable(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana/tidak-ada' => Http::response([], 404),
        ]);

        $this->get('/laporan-bencana/tidak-ada')->assertNotFound();
    }
}
