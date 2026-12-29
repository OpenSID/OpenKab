<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Setting;
use App\Services\ApiProxyService;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class ImageProxySettingControllerTest extends BaseTestCase
{
    use DatabaseTransactions;

    public function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Setting::updateOrCreate(['key' => ImageProxyAllowlistService::SETTING_KEY], [
            'name' => 'Daftar Host Image Proxy',
            'value' => json_encode(['lama.example.id']),
            'type' => 'image_proxy',
        ]);
        Cache::flush();
    }

    private function storedHosts(): array
    {
        return json_decode(Setting::where('key', ImageProxyAllowlistService::SETTING_KEY)->value('value'), true);
    }

    #[Test]
    public function test_index_renders_current_hosts()
    {
        $this->get(route('image-proxy.index'))
            ->assertStatus(200)
            ->assertSee('lama.example.id');
    }

    #[Test]
    public function test_update_saves_normalized_hosts()
    {
        $this->put(route('image-proxy.update'), [
            'hosts' => ['https://Desa.ID/profil', 'www.cdn.desa.id', 'desa.id:8080'],
        ])->assertRedirect(route('image-proxy.index'));

        $this->assertSame(['cdn.desa.id', 'desa.id'], $this->storedHosts());
    }

    #[Test]
    public function test_update_rejects_invalid_host_and_keeps_previous_value()
    {
        $this->put(route('image-proxy.update'), [
            'hosts' => ['bukan host', '10.0.0.1', 'localhost'],
        ])->assertSessionHasErrors('hosts');

        $this->assertSame(['lama.example.id'], $this->storedHosts());
    }

    #[Test]
    public function test_generate_merges_desa_hosts_with_current_selection_without_saving()
    {
        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldReceive('get')->with('desa-aktif', \Mockery::any())->andReturn([
                'data' => [
                    ['attributes' => ['website' => 'https://www.desa-satu.id/', 'logo' => 'https://cdn.desa-satu.id/logo.png']],
                    ['attributes' => ['website' => 'desa-dua.id', 'logo' => null]],
                ],
            ]);
        });

        $response = $this->put(route('image-proxy.generate'), [
            'hosts' => ['lama.example.id', 'manual.example.org'],
        ]);

        $response->assertStatus(200)
            ->assertSee('desa-satu.id')
            ->assertSee('cdn.desa-satu.id')
            ->assertSee('desa-dua.id')
            ->assertSee('manual.example.org');

        // Belum disimpan sampai admin menekan Simpan
        $this->assertSame(['lama.example.id'], $this->storedHosts());
    }

    #[Test]
    public function test_generate_shows_error_when_api_unavailable()
    {
        $this->mock(ApiProxyService::class, function ($mock) {
            $mock->shouldReceive('get')->andReturn(null);
        });

        $this->put(route('image-proxy.generate'), ['hosts' => ['lama.example.id']])
            ->assertStatus(200)
            ->assertSee('Data desa tidak dapat diambil');
    }
}
