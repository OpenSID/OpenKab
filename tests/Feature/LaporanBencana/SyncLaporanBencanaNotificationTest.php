<?php

declare(strict_types=1);

namespace Tests\Feature\LaporanBencana;

use App\Models\Identitas;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * FR-005/FR-006/FR-007: job `laporan-bencana:sync` membuat satu notifikasi
 * per laporan baru untuk setiap user berizin `laporan-bencana-read`, tidak
 * duplikat pada run berikutnya tanpa perubahan baru, dan notifikasi mengarah
 * ke halaman detail.
 */
class SyncLaporanBencanaNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.databaseGabunganUrl' => 'https://api.example.test', 'laporanbencana.cache_ttl' => 0]);
        Setting::query()->updateOrCreate(['key' => 'database_gabungan_api_key'], ['name' => 'API Key', 'value' => 'token-uji']);
        // Job butuh `Identitas::first()->kode_kabupaten` non-null — nilai persisnya tidak
        // relevan di sini, jadi jangan timpa baris eksisting: hanya buat bila tabel kosong.
        if (Identitas::first() === null) {
            Identitas::create(['nama_aplikasi' => 'OpenKab Uji', 'kode_kabupaten' => 'UJI-3201']);
        }
        Cache::flush();
        $this->actingAsNull();
    }

    private function actingAsNull(): void
    {
        // Job berjalan tanpa konteks HTTP/user login — tidak perlu actingAs.
    }

    private function fakeSatuLaporanBaru(): void
    {
        Http::fake(function ($request) {
            if (str_contains((string) $request->url(), 'diperbarui_sejak')) {
                return Http::response(['data' => []], 200);
            }

            return Http::response([
                'data' => [[
                    'id' => 'lb_0001',
                    'jenis_bencana_kode' => 'banjir',
                    'lokasi' => ['desa' => 'Suka Maju', 'kecamatan' => 'Kec A', 'kabupaten' => '3201'],
                    'status' => 'diverifikasi',
                    'diverifikasi_pada' => '2026-12-30T15:30:00Z',
                ]],
                'meta' => ['pagination' => ['total' => 1]],
            ], 200);
        });
    }

    public function test_job_membuat_satu_notifikasi_per_user_berizin(): void
    {
        $penerima = makeRole('bpbd', ['laporan-bencana-read']);
        $this->fakeSatuLaporanBaru();

        Artisan::call('laporan-bencana:sync');

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $penerima->id)->count());

        $notifikasi = DB::table('notifications')->where('notifiable_id', $penerima->id)->first();
        $data = json_decode($notifikasi->data, true);
        $this->assertSame('lb_0001', $data['id_laporan']);
        $this->assertStringContainsString('/laporan-bencana/lb_0001', $data['tautan_detail']);
    }

    public function test_job_kedua_tanpa_perubahan_tidak_membuat_notifikasi_duplikat(): void
    {
        $penerima = makeRole('bpbd', ['laporan-bencana-read']);
        $this->fakeSatuLaporanBaru();

        Artisan::call('laporan-bencana:sync');
        Artisan::call('laporan-bencana:sync');

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $penerima->id)->count());
    }

    public function test_user_tanpa_izin_tidak_menerima_notifikasi(): void
    {
        $tanpaIzin = makeRole('warga', []);
        $this->fakeSatuLaporanBaru();

        Artisan::call('laporan-bencana:sync');

        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $tanpaIzin->id)->count());
    }
}
