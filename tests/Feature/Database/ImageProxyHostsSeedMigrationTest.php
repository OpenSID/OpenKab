<?php

namespace Tests\Feature\Database;

use App\Models\Setting;
use App\Services\ApiProxyService;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class ImageProxyHostsSeedMigrationTest extends BaseTestCase
{
    use DatabaseTransactions;

    private const MIGRATION = 'database/migrations/2026_12_21_100200_generate_awal_image_proxy_allowed_hosts.php';

    public function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Setting::updateOrCreate(['key' => ImageProxyAllowlistService::SETTING_KEY], [
            'name' => 'Daftar Host Image Proxy',
            'value' => '[]',
            'type' => 'image_proxy',
        ]);
        Cache::flush();
    }

    private function migration(): object
    {
        return require base_path(self::MIGRATION);
    }

    private function storedHosts(): array
    {
        return json_decode(Setting::where('key', ImageProxyAllowlistService::SETTING_KEY)->value('value'), true);
    }

    #[Test]
    public function test_up_seeds_hosts_from_desa_data()
    {
        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldReceive('get')->with('desa-aktif', \Mockery::any(), 10)->andReturn([
                'data' => [
                    ['attributes' => ['website' => 'https://www.desa-satu.id', 'logo' => 'https://cdn.desa-satu.id/l.png']],
                ],
            ]);
        });

        $this->migration()->up();

        $this->assertSame(['cdn.desa-satu.id', 'desa-satu.id'], $this->storedHosts());
    }

    #[Test]
    public function test_up_keeps_empty_list_when_api_unavailable()
    {
        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldReceive('get')->andReturn(null);
        });

        $this->migration()->up();

        $this->assertSame([], $this->storedHosts());
    }

    #[Test]
    public function test_up_does_not_overwrite_existing_hosts()
    {
        Setting::where('key', ImageProxyAllowlistService::SETTING_KEY)->update(['value' => json_encode(['manual.example.org'])]);
        Cache::flush();

        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldNotReceive('get');
        });

        $this->migration()->up();

        $this->assertSame(['manual.example.org'], $this->storedHosts());
    }

    #[Test]
    public function test_down_does_not_remove_hosts()
    {
        Setting::where('key', ImageProxyAllowlistService::SETTING_KEY)->update(['value' => json_encode(['manual.example.org'])]);

        $this->migration()->down();

        $this->assertSame(['manual.example.org'], $this->storedHosts());
    }

    #[Test]
    public function test_up_does_not_fail_migration_when_api_throws()
    {
        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldReceive('get')->andThrow(new \RuntimeException('timeout'));
        });

        $this->migration()->up();

        $this->assertSame([], $this->storedHosts());
    }
}
