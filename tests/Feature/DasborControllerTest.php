<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\BaseTestCase;

class DasborControllerTest extends BaseTestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_can_access_dasbor_index()
    {
        $response = $this->get(route('dasbor'));

        $response->assertStatus(200);
        $response->assertViewIs('dasbor.index');
        $response->assertViewHas('data');
        $response->assertViewHas('categoriesItems');
    }

    #[Test]
    public function it_returns_correct_categories_items_structure()
    {
        $response = $this->get(route('dasbor'));

        $response->assertViewHas('categoriesItems', function ($categoriesItems) {
            return is_array($categoriesItems) &&
                count($categoriesItems) === 4 &&
                collect($categoriesItems)->every(function ($item) {
                    return isset($item['key'], $item['url'], $item['text'], $item['value'], $item['icon']);
                });
        });
    }

    #[Test]
    public function it_has_correct_category_keys()
    {
        $response = $this->get(route('dasbor'));

        $response->assertViewHas('categoriesItems', function ($categoriesItems) {
            $keys = collect($categoriesItems)->pluck('key')->toArray();

            return $keys === ['kecamatan', 'desa', 'penduduk', 'keluarga'];
        });
    }

    #[Test]
    public function it_shows_warning_for_village_with_stale_sync(): void
    {
        Cache::flush();

        Http::fake(static function ($request) {
            if (! str_contains($request->url(), 'desa-aktif')) {
                return Http::response(['data' => []], 200);
            }

            return Http::response([
                'data' => [
                    [
                        'attributes' => [
                            'kode_desa' => '3171012002',
                            'nama_desa' => 'Desa Perlu Perhatian',
                            'nama_kecamatan' => 'Menteng',
                            'perubahan_terakhir' => now()->subDays(60)->toDateTimeString(),
                            'login_terakhir' => now()->subDays(60)->toDateTimeString(),
                            'penduduk' => 0,
                            'artikel' => 0,
                            'surat' => 0,
                            'traffic' => 0,
                        ],
                    ],
                ],
            ], 200);
        });

        $response = $this->get(route('dasbor'));

        $response->assertStatus(200);
        $response->assertViewHas('peringatan', fn ($peringatan) => $peringatan->count() === 1 && $peringatan->first()['nama_desa'] === 'Desa Perlu Perhatian');
        $response->assertSee('Desa Perlu Perhatian');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
