<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

/**
 * Versi aplikasi dan diagnosis cache di Pengaturan > Aplikasi (#1344).
 *
 * Menumpang halaman `pengaturan/settings` dan izin `pengaturan-settings`.
 */
class PengaturanInfoSistemTest extends BaseTestCase
{
    /**
     * Identitas build palsu di direktori sementara. Tidak memakai setUp() karena
     * BaseTestCase::setUp() public, sedangkan Pint mewajibkan setUp() protected.
     */
    private function siapkanBuildInfo(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);

        $dir = storage_path('framework/testing/info-sistem-'.uniqid());
        File::ensureDirectoryExists($dir.'/bootstrap/cache');
        File::put($dir.'/bootstrap/cache/build-info.json', json_encode([
            'version' => 'v2612.0.1',
            'commit' => 'abc1234def5678',
            'built_at' => '2026-12-21T03:00:00+00:00',
        ]));
        $this->app->instance(BuildInfoService::class, new BuildInfoService($dir, 'v2612.0.1'));

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($dir));
    }

    #[Test]
    public function halaman_aplikasi_menampilkan_versi_dan_diagnosis_cache(): void
    {
        $this->siapkanBuildInfo();
        config(['api_proxy.cache_ttl' => 3600]);

        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Versi Aplikasi')
            ->assertSee('v2612.0.1')
            ->assertSee('abc1234')
            ->assertSee('21-12-2026 10:00:00')
            ->assertSee('Dicatat saat pembaruan aplikasi')
            ->assertDontSee('php artisan')
            ->assertSee('Diagnosis Cache')
            ->assertSee('Config cache')
            ->assertSee('OPcache')
            ->assertSee('TTL 3600 detik')
            // Tabel pengaturan lama tetap tampil.
            ->assertSee('datatable-settings', false);
    }

    #[Test]
    public function permintaan_ajax_tabel_pengaturan_tetap_mengembalikan_json(): void
    {
        $this->getJson(route('settings.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['pagination']]);
    }

    #[Test]
    public function halaman_tidak_membocorkan_nilai_rahasia(): void
    {
        $this->siapkanBuildInfo();
        config(['database.redis.cache.password' => 'rahasia-redis-123']);

        $html = $this->get(route('settings.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString((string) config('app.key'), $html);
        $this->assertStringNotContainsString('rahasia-redis-123', $html);
        $this->assertStringNotContainsString((string) config('cache.stores.file.path'), $html);
        $this->assertStringNotContainsString(base_path(), $html);

        $passwordDb = (string) config('database.connections.'.config('database.default').'.password');

        if ($passwordDb !== '') {
            $this->assertStringNotContainsString($passwordDb, $html);
        }
    }

    #[Test]
    public function pengguna_tanpa_izin_pengaturan_settings_ditolak(): void
    {
        $this->siapkanBuildInfo();
        $this->actingAs(User::factory()->create());

        $this->get(route('settings.index'))
            ->assertForbidden()
            ->assertDontSee('abc1234');
    }

    #[Test]
    public function route_dilindungi_izin_pengaturan_settings(): void
    {
        $this->assertContains(
            'easyauthorize:pengaturan-settings',
            Route::getRoutes()->getByName('settings.index')->gatherMiddleware()
        );
    }
}
