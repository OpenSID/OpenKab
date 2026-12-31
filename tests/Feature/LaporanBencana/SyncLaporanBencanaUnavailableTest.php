<?php

declare(strict_types=1);

namespace Tests\Feature\LaporanBencana;

use App\Models\Identitas;
use App\Models\LaporanBencanaSyncState;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * FR-014/kontrak §3: kegagalan job polling dicatat lewat logging standar
 * Laravel (tanpa alerting aktif baru), dan `last_checked_at` TIDAK dimajukan
 * supaya laporan yang terlewat saat API down tetap terambil di percobaan
 * berikutnya.
 */
class SyncLaporanBencanaUnavailableTest extends TestCase
{
    protected string $kabupatenId;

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
        $this->kabupatenId = Identitas::first()->kode_kabupaten;

        Cache::flush();
    }

    public function test_kegagalan_api_dicatat_lewat_log_error(): void
    {
        Http::fake(['*/api/v1/laporan-bencana*' => Http::response([], 503)]);
        Log::spy();

        Artisan::call('laporan-bencana:sync');

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => str_contains($message, 'LaporanBencana'));
    }

    public function test_last_checked_at_tidak_maju_saat_api_gagal(): void
    {
        Http::fake(['*/api/v1/laporan-bencana*' => Http::response([], 503)]);

        Artisan::call('laporan-bencana:sync');

        $state = LaporanBencanaSyncState::where('kabupaten_id', $this->kabupatenId)->first();
        $this->assertNull($state->last_checked_at);
    }

    public function test_tidak_ada_notifikasi_dibuat_saat_api_gagal(): void
    {
        makeRole('bpbd', ['laporan-bencana-read']);
        Http::fake(['*/api/v1/laporan-bencana*' => Http::response([], 503)]);

        Artisan::call('laporan-bencana:sync');

        $this->assertDatabaseCount('notifications', 0);
    }
}
