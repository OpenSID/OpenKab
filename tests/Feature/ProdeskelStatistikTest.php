<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ProdeskelStatistikService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\BaseTestCase;

class ProdeskelStatistikTest extends BaseTestCase
{
    private function siapkanKonfigurasi(): void
    {
        config([
            'app.databaseGabunganUrl' => 'https://api.example.test',
            'prodeskel.endpoints.produksi' => '/api/v1/prodeskel/ddk/produksi',
            'prodeskel.page_size' => 2,
            'prodeskel.max_pages' => 5,
            'prodeskel.cache_ttl' => 60,
        ]);

        Cache::flush();
    }

    private function fakeProduksi(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();

            if (! str_contains($url, '/api/v1/prodeskel/ddk/produksi')) {
                return Http::response(['data' => []], 200);
            }

            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $halaman = (int) ($query['page']['number'] ?? 1);

            $data = [
                1 => [
                    ['prodeskel_ddk_id' => 1, 'kode_komoditas' => 'k1_6a_7', 'luas_panen' => 2.5, 'jumlah_pohon' => 0, 'nilai_produksi_per_satuan' => 1000],
                    ['prodeskel_ddk_id' => 2, 'kode_komoditas' => 'k1_6a_7', 'luas_panen' => 1.5, 'jumlah_pohon' => 0, 'nilai_produksi_per_satuan' => 500],
                ],
                2 => [
                    ['prodeskel_ddk_id' => 1, 'kode_komoditas' => 'k1_6a_7', 'luas_panen' => 0.5, 'jumlah_pohon' => 0, 'nilai_produksi_per_satuan' => 250],
                    ['prodeskel_ddk_id' => 3, 'kode_komoditas' => 'k1_6g_1', 'luas_panen' => 0, 'jumlah_pohon' => 0, 'nilai_produksi_per_satuan' => 750],
                ],
            ];

            return Http::response([
                'data' => array_map(static fn (array $row): array => [
                    'type' => 'prodeskel_ddk_produksi',
                    'id' => $row['prodeskel_ddk_id'].'-'.$row['kode_komoditas'],
                    'attributes' => $row,
                ], $data[$halaman] ?? []),
                'meta' => [
                    'pagination' => [
                        'total' => 4,
                        'per_page' => 2,
                        'current_page' => $halaman,
                        'last' => 2,
                    ],
                ],
            ], 200);
        });
    }

    public function test_service_mengagregasi_data_produksi_dari_beberapa_halaman(): void
    {
        $this->siapkanKonfigurasi();
        $this->fakeProduksi();

        $hasil = app(ProdeskelStatistikService::class)->statistikProduksi();

        $this->assertTrue($hasil['tersedia']);
        $this->assertTrue($hasil['ada_data']);
        $this->assertSame(3, $hasil['ringkasan']['total_keluarga']);
        $this->assertSame(2, $hasil['ringkasan']['total_komoditas']);
        $this->assertSame(2, $hasil['ringkasan']['total_kategori']);

        $tanamanPangan = collect($hasil['kategori'])->firstWhere('kode', 'k1_6a');

        $this->assertNotNull($tanamanPangan);
        $this->assertSame('Tanaman Pangan', $tanamanPangan['nama']);
        $this->assertCount(1, $tanamanPangan['items']);
        $this->assertSame('Padi sawah', $tanamanPangan['items'][0]['komoditas']);
        $this->assertEqualsWithDelta(4.5, $tanamanPangan['items'][0]['luas_panen'], 0.001);
        $this->assertSame(2, $tanamanPangan['items'][0]['jumlah_keluarga']);
        $this->assertEqualsWithDelta(1750.0, $tanamanPangan['items'][0]['nilai_produksi'], 0.001);

        $perikanan = collect($hasil['kategori'])->firstWhere('kode', 'k1_6g');

        $this->assertNotNull($perikanan);
        $this->assertSame('Perikanan', $perikanan['nama']);
        $this->assertSame('Tuna', $perikanan['items'][0]['komoditas']);
    }

    public function test_service_menandai_tidak_tersedia_saat_api_gagal(): void
    {
        $this->siapkanKonfigurasi();

        Http::fake([
            '*prodeskel/ddk/produksi*' => Http::response(['message' => 'Not Found'], 404),
        ]);

        $hasil = app(ProdeskelStatistikService::class)->statistikProduksi();

        $this->assertFalse($hasil['tersedia']);
        $this->assertFalse($hasil['ada_data']);
        $this->assertNotNull($hasil['pesan']);
        $this->assertSame([], $hasil['kategori']);
    }

    public function test_halaman_statistik_menampilkan_komoditas(): void
    {
        $this->siapkanKonfigurasi();
        $this->fakeProduksi();

        $permission = Permission::findOrCreate('prodeskel-statistik-read', 'web');
        $user = User::first();
        setPermissionsTeamId($user->getTeamId());
        $user->givePermissionTo($permission);

        $response = $this->get(route('prodeskel.statistik'));

        $response->assertStatus(200);
        $response->assertViewIs('prodeskel.statistik.index');
        $response->assertSee('Statistik Komoditas Prodeskel');
        $response->assertSee('Padi sawah');
        $response->assertSee('Tuna');
    }
}
