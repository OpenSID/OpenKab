<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\BaseTestCase;

class SkorKualitasControllerTest extends BaseTestCase
{
    private function fakeDesaAktif(): void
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
                            'kode_desa' => '3171012001',
                            'nama_desa' => 'Desa Aktif',
                            'nama_kecamatan' => 'Menteng',
                            'perubahan_terakhir' => now()->subDay()->toDateTimeString(),
                            'login_terakhir' => now()->toDateTimeString(),
                            'penduduk' => 1200,
                            'artikel' => 10,
                            'surat' => 50,
                            'traffic' => 900,
                        ],
                    ],
                    [
                        'attributes' => [
                            'kode_desa' => '3171012002',
                            'nama_desa' => 'Desa Pasif',
                            'nama_kecamatan' => 'Menteng',
                            'perubahan_terakhir' => now()->subDays(200)->toDateTimeString(),
                            'login_terakhir' => now()->subDays(200)->toDateTimeString(),
                            'penduduk' => 0,
                            'artikel' => 0,
                            'surat' => 0,
                            'traffic' => 0,
                        ],
                    ],
                ],
            ], 200);
        });
    }

    private function beriIzin(User $user): void
    {
        $permission = Permission::findOrCreate('laporan-desa-aktif-read', 'web');
        setPermissionsTeamId($user->getTeamId());
        $user->givePermissionTo($permission);
    }

    public function test_halaman_skor_kualitas_menampilkan_desa_dengan_skor(): void
    {
        $this->fakeDesaAktif();
        $this->beriIzin(User::first());

        $response = $this->get(route('kualitas-data.index'));

        $response->assertStatus(200);
        $response->assertViewIs('laporan.skor_kualitas.index');
        $response->assertSee('3171012001');
        $response->assertSee('Desa Pasif');
        $response->assertSee('Skor Kualitas Data');
    }

    public function test_filter_status_menyaring_desa_kurang(): void
    {
        $this->fakeDesaAktif();
        $this->beriIzin(User::first());

        $response = $this->get(route('kualitas-data.index', ['status' => 'Kurang']));

        $response->assertStatus(200);
        $response->assertSee('3171012002');
        $response->assertDontSee('3171012001');
    }
}
