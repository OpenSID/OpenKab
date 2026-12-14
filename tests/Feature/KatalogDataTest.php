<?php

namespace Tests\Feature;

use App\Models\KatalogData;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Tests\BaseTestCase;

class KatalogDataTest extends BaseTestCase
{
    private function beriIzinBacaKatalog(User $user): void
    {
        $permission = Permission::findOrCreate('katalog-data-read', 'web');
        setPermissionsTeamId($user->getTeamId());
        $user->givePermissionTo($permission);
    }

    public function test_halaman_katalog_menampilkan_dataset(): void
    {
        KatalogData::create([
            'nama_dataset' => 'Dataset Uji 337',
            'produsen' => 'Dinas Uji',
            'satuan' => 'Jiwa',
            'frekuensi' => 'Bulanan',
            'klasifikasi' => 'Terbatas',
        ]);

        $user = User::first();
        $this->beriIzinBacaKatalog($user);

        $response = $this->get(route('katalog-data.index'));

        $response->assertStatus(200);
        $response->assertViewIs('katalog-data.index');
        $response->assertSee('Katalog Metadata Dataset');
        $response->assertSee('Dataset Uji 337');
        $response->assertSee('Dinas Uji');
        $response->assertSee('Terbatas');
    }

    public function test_pencarian_katalog_memfilter_dataset(): void
    {
        KatalogData::create(['nama_dataset' => 'Dataset Alpha 337']);
        KatalogData::create(['nama_dataset' => 'Dataset Beta 337']);

        $user = User::first();
        $this->beriIzinBacaKatalog($user);

        $response = $this->get(route('katalog-data.index', ['q' => 'Alpha']));

        $response->assertStatus(200);
        $response->assertSee('Dataset Alpha 337');
        $response->assertDontSee('Dataset Beta 337');
    }
}
