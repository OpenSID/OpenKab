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
 * FR-008/FR-009/SC-003: hanya user berizin `laporan-bencana-read` yang bisa
 * mengakses menu/halaman fitur ini; akses langsung lewat URL tanpa izin
 * MUST ditolak (403), bukan halaman kosong yang menyesatkan. Fitur ini
 * read-only — tidak ada aksi tulis untuk diuji.
 */
class LaporanBencanaPermissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.databaseGabunganUrl' => 'https://api.example.test', 'laporanbencana.cache_ttl' => 0]);
        Setting::query()->updateOrCreate(['key' => 'database_gabungan_api_key'], ['name' => 'API Key', 'value' => 'token-uji']);
        Cache::flush();
    }

    public function test_akses_ditolak_403_tanpa_izin_pada_daftar(): void
    {
        $this->actingAs(makeRole('warga', []));

        $this->get('/laporan-bencana')->assertForbidden();
    }

    public function test_akses_ditolak_403_tanpa_izin_pada_detail(): void
    {
        $this->actingAs(makeRole('warga-2', []));

        $this->get('/laporan-bencana/lb_0001')->assertForbidden();
    }

    public function test_menu_tidak_tampil_tanpa_izin(): void
    {
        $this->actingAs(makeRole('warga-3', []));

        $this->get('/beranda')->assertOk()->assertDontSee('Laporan Bencana');
    }

    public function test_akses_penuh_dengan_izin(): void
    {
        $this->actingAs(makeRole('bpbd-akses-penuh', ['laporan-bencana-read']));

        Http::fake(['*/api/v1/laporan-bencana*' => Http::response(['data' => []], 200)]);

        $this->get('/laporan-bencana')->assertOk();
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/laporan-bencana')->assertRedirect('/login');
    }
}
