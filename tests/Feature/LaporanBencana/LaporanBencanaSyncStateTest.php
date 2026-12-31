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
use Tests\TestCase;

uses(DatabaseTransactions::class);

/**
 * R5/FR-005: cursor polling tersimpan satu baris per `kabupaten_id`.
 * `last_checked_at` null berarti belum pernah polling — run pertama MUST
 * mengambil seluruh laporan `diverifikasi` tanpa batas bawah waktu (tidak
 * mengirim `diperbarui_sejak`).
 */
class LaporanBencanaSyncStateTest extends TestCase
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
        Http::fake(['*/api/v1/laporan-bencana*' => Http::response(['data' => []], 200)]);
    }

    public function test_run_pertama_tidak_mengirim_diperbarui_sejak(): void
    {
        $this->assertDatabaseMissing('laporan_bencana_sync_states', ['kabupaten_id' => $this->kabupatenId]);

        Artisan::call('laporan-bencana:sync');

        Http::assertSent(fn ($request) => ! str_contains((string) $request->url(), 'diperbarui_sejak'));
        $this->assertDatabaseHas('laporan_bencana_sync_states', ['kabupaten_id' => $this->kabupatenId]);
    }

    public function test_run_kedua_mengirim_diperbarui_sejak_dari_cursor_tersimpan(): void
    {
        Artisan::call('laporan-bencana:sync');
        $state = LaporanBencanaSyncState::where('kabupaten_id', $this->kabupatenId)->first();
        $this->assertNotNull($state->last_checked_at);

        Artisan::call('laporan-bencana:sync');

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), 'diperbarui_sejak'));
    }

    public function test_satu_baris_per_kabupaten_id(): void
    {
        Artisan::call('laporan-bencana:sync');
        Artisan::call('laporan-bencana:sync');

        $this->assertSame(1, LaporanBencanaSyncState::where('kabupaten_id', $this->kabupatenId)->count());
    }
}
