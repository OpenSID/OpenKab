<?php

namespace Tests\Feature\Services;

use App\Services\CacheDiagnosisService;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Diagnosis cache (#1344): hanya nama driver, status, dan angka agregat.
 */
class CacheDiagnosisServiceTest extends TestCase
{
    #[Test]
    public function meringkas_driver_cache_framework_opcache_dan_proxy_api(): void
    {
        config([
            'cache.default' => 'array',
            'api_proxy.enabled' => true,
            'api_proxy.cache_ttl' => 1800,
        ]);

        $hasil = (new CacheDiagnosisService)->get();

        $this->assertSame(['store' => 'array', 'driver' => 'array'], $hasil['driver']);
        $this->assertSame(['config', 'route', 'event'], array_keys($hasil['framework']));
        foreach ($hasil['framework'] as $status) {
            $this->assertIsBool($status);
        }
        $this->assertArrayHasKey('tersedia', $hasil['opcache']);
        $this->assertArrayHasKey('aktif', $hasil['opcache']);
        $this->assertSame(['aktif' => true, 'ttl' => 1800], $hasil['api_proxy']);
    }

    #[Test]
    public function proxy_api_nonaktif_terbaca(): void
    {
        config(['api_proxy.enabled' => false]);

        $this->assertFalse((new CacheDiagnosisService)->apiProxy()['aktif']);
    }

    #[Test]
    public function jumlah_berkas_cache_null_bila_driver_bukan_file(): void
    {
        config(['cache.default' => 'array']);

        $this->assertNull((new CacheDiagnosisService)->jumlahBerkasCache());
    }

    #[Test]
    public function jumlah_berkas_cache_dihitung_untuk_driver_file(): void
    {
        $dir = storage_path('framework/testing/cache-diagnosa-'.uniqid());
        mkdir($dir.'/ab/cd', 0777, true);
        file_put_contents($dir.'/ab/cd/satu', 'x');
        file_put_contents($dir.'/ab/dua', 'x');

        config([
            'cache.default' => 'berkas_uji',
            'cache.stores.berkas_uji' => ['driver' => 'file', 'path' => $dir],
        ]);

        try {
            $this->assertSame(2, (new CacheDiagnosisService)->jumlahBerkasCache());
        } finally {
            File::deleteDirectory($dir);
        }
    }

    #[Test]
    public function hasil_tidak_memuat_nilai_rahasia(): void
    {
        config([
            'cache.default' => 'file',
            'database.redis.cache.password' => 'rahasia-redis-123',
        ]);

        $json = json_encode((new CacheDiagnosisService)->get());

        $this->assertStringNotContainsString('rahasia-redis-123', $json);
        $this->assertStringNotContainsString((string) config('app.key'), $json);
        $this->assertStringNotContainsString(str_replace('\\', '/', (string) config('cache.stores.file.path')), str_replace('\\\\', '/', $json));
    }
}
