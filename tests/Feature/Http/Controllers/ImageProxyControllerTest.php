<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Setting;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class ImageProxyControllerTest extends BaseTestCase
{
    use DatabaseTransactions;

    public function setUp(): void
    {
        parent::setUp();
        // Clear cache before each test
        Cache::flush();
        // Allowlist host untuk seluruh test; test allowlist menimpa nilai ini
        $this->setAllowedHosts(['example.com']);
        // Spy on Log facade to allow logging without strict expectations
        Log::spy();
    }

    private function setAllowedHosts(array $hosts): void
    {
        Setting::updateOrCreate(['key' => ImageProxyAllowlistService::SETTING_KEY], [
            'name' => 'Daftar Host Image Proxy',
            'value' => json_encode($hosts),
            'type' => 'image_proxy',
        ]);
        Cache::flush();
    }

    /**
     * Test proxy with invalid URL.
     */
    public function test_proxy_with_invalid_url()
    {
        $response = $this->get('/image-proxy?url=invalid-url');

        $response->assertStatus(400);
    }

    /**
     * Test proxy with empty URL.
     */
    public function test_proxy_with_empty_url()
    {
        $response = $this->get('/image-proxy');

        $response->assertStatus(400);
    }

    /**
     * Test proxy with valid URL but non-image content type.
     */
    public function test_proxy_with_non_image_content()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response('not an image', 200, ['Content-Type' => 'text/html']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(400);
    }

    /**
     * Test proxy with successful image fetch.
     */
    public function test_proxy_with_successful_image_fetch()
    {
        $url = 'https://example.com/image.jpg';
        $imageContent = 'fake image data';
        $contentType = 'image/jpeg';

        Http::fake([
            $url => Http::response($imageContent, 200, ['Content-Type' => $contentType]),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200)
            ->assertHeader('Content-Type', $contentType);

        $this->assertEquals($imageContent, $response->getContent());
    }

    /**
     * Test proxy serves from cache.
     */
    public function test_proxy_serves_from_cache()
    {
        $url = 'https://example.com/image.jpg';
        $imageContent = 'cached image data';
        $contentType = 'image/png';
        $cacheKey = 'image_proxy_'.md5($url);

        // Manually set cache
        Cache::put($cacheKey, ['content' => $imageContent, 'content_type' => $contentType], 3600);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200)
            ->assertHeader('Content-Type', $contentType);

        $this->assertEquals($imageContent, $response->getContent());
    }

    /**
     * Test proxy with failed external request.
     */
    public function test_proxy_with_failed_external_request()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response(null, 404),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(404);
    }

    /**
     * Test proxy with exception during fetch.
     */
    public function test_proxy_with_exception_during_fetch()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => function () {
                throw new \Exception('Network error');
            },
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(404);
    }

    /**
     * Test proxy rejects host outside the allowlist without contacting it.
     */
    public function test_proxy_rejects_host_not_in_allowlist()
    {
        $url = 'https://evil.test/image.jpg';

        Http::fake();

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(403);
        Http::assertNothingSent();
    }

    /**
     * Test proxy rejects every host when the allowlist is empty (fail-closed).
     */
    public function test_proxy_rejects_all_hosts_when_allowlist_empty()
    {
        $this->setAllowedHosts([]);

        Http::fake();

        $response = $this->get('/image-proxy?url='.urlencode('https://example.com/image.jpg'));

        $response->assertStatus(403);
        Http::assertNothingSent();
    }

    /**
     * Test proxy accepts a subdomain of an allowlisted host, case-insensitively.
     */
    public function test_proxy_accepts_subdomain_of_allowlisted_host()
    {
        $url = 'https://Desa.Example.com/logo.png';

        Http::fake([
            '*' => Http::response('png data', 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200);
    }

    /**
     * Test proxy does not accept a host that merely ends with an allowlisted name.
     */
    public function test_proxy_rejects_lookalike_host()
    {
        Http::fake();

        $response = $this->get('/image-proxy?url='.urlencode('https://notexample.com/image.jpg'));

        $response->assertStatus(403);
        Http::assertNothingSent();
    }

    /**
     * Test successful response carries public Cache-Control so browsers can store it.
     */
    public function test_proxy_sets_cache_control_header()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200);
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=3600', $response->headers->get('Cache-Control'));
    }

    /**
     * Test cached response also carries Cache-Control.
     */
    public function test_proxy_cached_response_sets_cache_control_header()
    {
        $url = 'https://example.com/image.jpg';

        Cache::put('image_proxy_'.md5($url), ['content' => 'cached', 'content_type' => 'image/png'], 3600);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200);
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    /**
     * Test successful requests are not logged at info level.
     */
    public function test_proxy_does_not_log_each_request_at_info_level()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->get('/image-proxy?url='.urlencode($url));

        Log::shouldNotHaveReceived('info');
    }

    /**
     * Redirect ke alamat internal di luar allowlist ditolak, tidak diikuti.
     */
    public function test_proxy_rejects_redirect_to_host_outside_allowlist()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(403);
        Http::assertSentCount(1);
    }

    /**
     * Redirect absolut ke host yang diizinkan diikuti.
     */
    public function test_proxy_follows_redirect_to_allowed_host()
    {
        $url = 'https://example.com/image.jpg';

        Http::fake([
            $url => Http::response('', 301, ['Location' => 'https://cdn.example.com/final.jpg']),
            'https://cdn.example.com/final.jpg' => Http::response('final image', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200);
        $this->assertEquals('final image', $response->getContent());
    }

    /**
     * Redirect relatif (path absolut) pada host yang sama diikuti.
     */
    public function test_proxy_follows_relative_redirect_on_same_host()
    {
        $url = 'https://example.com/old.jpg';

        Http::fake([
            $url => Http::response('', 302, ['Location' => '/new.jpg']),
            'https://example.com/new.jpg' => Http::response('new image', 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(200);
        $this->assertEquals('new image', $response->getContent());
    }

    /**
     * Rantai redirect melebihi batas hop ditolak.
     */
    public function test_proxy_rejects_too_many_redirects()
    {
        $url = 'https://example.com/loop';

        Http::fake([
            $url => Http::response('', 302, ['Location' => '/loop']),
        ]);

        $response = $this->get('/image-proxy?url='.urlencode($url));

        $response->assertStatus(403);
    }
}
