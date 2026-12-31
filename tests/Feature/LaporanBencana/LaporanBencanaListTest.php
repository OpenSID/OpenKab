<?php

declare(strict_types=1);

namespace Tests\Feature\LaporanBencana;

use App\Models\Identitas;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * FR-002/FR-003: halaman daftar hanya menampilkan laporan `diverifikasi`,
 * terurut `diverifikasi_pada` terbaru, dengan field ringkasan baris, dan
 * keterangan ramah saat kosong (Acceptance Scenario 4).
 */
class LaporanBencanaListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.databaseGabunganUrl' => 'https://api.example.test', 'laporanbencana.cache_ttl' => 0]);
        Setting::query()->updateOrCreate(['key' => 'database_gabungan_api_key'], ['name' => 'API Key', 'value' => 'token-uji']);
        // Controller butuh `Identitas::first()->kode_kabupaten` non-null (FR-013 guard) —
        // nilai persisnya tidak relevan di sini (Http::fake tidak menguji kabupaten_id),
        // jadi jangan timpa baris eksisting: hanya buat bila tabel benar-benar kosong.
        if (Identitas::first() === null) {
            Identitas::create(['nama_aplikasi' => 'OpenKab Uji', 'kode_kabupaten' => 'UJI-3201']);
        }
        Cache::flush();
        $this->actingAs(makeRole('bpbd', ['laporan-bencana-read']));
    }

    public function test_baris_menampilkan_ringkasan_laporan(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response([
                'data' => [[
                    'id' => 'lb_0001',
                    'jenis_bencana_kode' => 'banjir',
                    'waktu_kejadian' => '2026-12-30T14:00:00Z',
                    'lokasi' => ['desa' => 'Suka Maju', 'kecamatan' => 'Kec A', 'kabupaten' => 'Kab X'],
                    'ringkasan_korban' => ['meninggal' => 0, 'hilang' => 0, 'luka_berat' => 0, 'luka_ringan' => 0, 'mengungsi' => 12, 'terdampak' => 48],
                    'status' => 'diverifikasi',
                    'diverifikasi_pada' => '2026-12-30T15:30:00Z',
                ]],
                'meta' => ['pagination' => ['halaman' => 1, 'per_halaman' => 50, 'total' => 1]],
            ], 200),
        ]);

        $this->get('/laporan-bencana')
            ->assertOk()
            ->assertSee('banjir')
            ->assertSee('Suka Maju')
            ->assertSee('Kec A');
    }

    public function test_keadaan_kosong_tampil_ramah(): void
    {
        Http::fake([
            '*/api/v1/laporan-bencana*' => Http::response(['data' => [], 'meta' => ['pagination' => ['total' => 0]]], 200),
        ]);

        $this->get('/laporan-bencana')
            ->assertOk()
            ->assertSee('Belum ada laporan');
    }
}
