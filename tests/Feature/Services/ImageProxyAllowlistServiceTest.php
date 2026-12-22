<?php

namespace Tests\Feature\Services;

use App\Models\Setting;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class ImageProxyAllowlistServiceTest extends BaseTestCase
{
    use DatabaseTransactions;

    private ImageProxyAllowlistService $service;

    public function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->service = new ImageProxyAllowlistService;
    }

    #[Test]
    public function test_parse_hosts_normalizes_and_reports_invalid()
    {
        $result = $this->service->parseHosts([
            'https://Desa.ID/profil?x=1',
            'www.desa.id',
            'cdn.desa.id:443',
            '',
            '127.0.0.1',
            'tanpa-titik',
            'user@desa.id',
        ]);

        $this->assertSame(['cdn.desa.id', 'desa.id'], $result['hosts']);
        $this->assertSame(['127.0.0.1', 'tanpa-titik', 'user@desa.id'], $result['invalid']);
    }

    #[Test]
    public function test_hosts_from_desa_reads_website_and_logo()
    {
        $hosts = $this->service->hostsFromDesa([
            ['attributes' => ['website' => 'https://www.desa-a.id', 'logo' => 'https://img.desa-a.id/l.png']],
            ['attributes' => ['website' => null, 'logo' => 'https://img.desa-b.id/l.png']],
            ['attributes' => ['website' => '', 'logo' => '']],
        ]);

        $this->assertSame(['desa-a.id', 'img.desa-a.id', 'img.desa-b.id'], $hosts);
    }

    #[Test]
    public function test_merge_keeps_existing_and_adds_new_without_duplicates()
    {
        $this->assertSame(
            ['a.id', 'b.id', 'c.id'],
            $this->service->mergeHosts(['b.id', 'a.id'], ['a.id', 'c.id'])
        );
    }

    #[Test]
    public function test_is_allowed_matches_exact_and_subdomain_only()
    {
        $this->service->save(['desa.id']);

        $this->assertTrue($this->service->isAllowed('desa.id'));
        $this->assertTrue($this->service->isAllowed('CDN.Desa.ID'));
        $this->assertFalse($this->service->isAllowed('notdesa.id'));
        $this->assertFalse($this->service->isAllowed('desa.id.evil.test'));
    }

    #[Test]
    public function test_save_persists_and_refreshes_cache()
    {
        $this->assertFalse($this->service->isAllowed('desa.id'));

        $this->service->save(['desa.id']);

        $this->assertSame(
            ['desa.id'],
            json_decode(Setting::where('key', ImageProxyAllowlistService::SETTING_KEY)->value('value'), true)
        );
        $this->assertTrue($this->service->isAllowed('desa.id'));
    }

    #[Test]
    public function test_parse_hosts_accepts_punycode_tld()
    {
        $result = $this->service->parseHosts(['desa.contoh.xn--p1ai', '127.0.0.1']);

        $this->assertSame(['desa.contoh.xn--p1ai'], $result['hosts']);
        $this->assertSame(['127.0.0.1'], $result['invalid']);
    }
}
