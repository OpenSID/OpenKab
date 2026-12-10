<?php

namespace Tests\Feature;

use App\Listeners\MenuListener;
use App\Models\Team;
use App\Models\User;
use App\Services\ConfigApiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use JeroenNoten\LaravelAdminLte\Events\BuildingMenu;
use JeroenNoten\LaravelAdminLte\Menu\Builder;
use Mockery;
use Tests\TestCase;

class MenuListenerDataPresisiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_menu_datapresisi_tetap_tampil_saat_presisi_enabled_false(): void
    {
        // Regresi issue #1006: menu Data Presisi tidak boleh disembunyikan
        // hanya karena session presisi_enabled bernilai false.
        session(['presisi_enabled' => false]);

        $user = User::factory()->create();
        $this->actingAs($user);

        $team = Team::create([
            'name' => 'Tim Uji Presisi '.Str::random(6),
            'menu' => [
                ['text' => 'Beranda', 'permission' => 'beranda'],
                ['text' => 'Data Presisi', 'permission' => 'datapresisi'],
            ],
            'menu_order' => null,
        ]);
        $user->team()->attach($team->id);

        $configApi = Mockery::mock(ConfigApiService::class);
        $configApi->shouldReceive('kabupaten')->with(Mockery::any())->andReturn(collect());

        $addedMenus = [];
        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('addIn')->atLeast()->once();
        $builder->shouldReceive('add')
            ->atLeast()->once()
            ->andReturnUsing(function ($menu) use (&$addedMenus) {
                $addedMenus[] = $menu;
            });

        $listener = new MenuListener($configApi);
        $listener->handle(new BuildingMenu($builder));

        $permissions = collect($addedMenus)->pluck('permission')->all();

        $this->assertContains('beranda', $permissions);
        $this->assertContains(
            'datapresisi',
            $permissions,
            'Menu Data Presisi harus tetap ditambahkan walau presisi_enabled false.'
        );
    }
}
