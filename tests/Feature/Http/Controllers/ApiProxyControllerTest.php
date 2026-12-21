<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\ApiProxyController;
use App\Models\Team;
use App\Models\User;
use App\Services\ApiProxyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\BaseTestCase;

class ApiProxyControllerTest extends BaseTestCase
{
    use DatabaseTransactions;

    public function setUp(): void
    {
        parent::setUp();

        // Set up config for api_proxy
        Config::set('api_proxy.default_timeout', 30);
        Config::set('api_proxy.cache_ttl', 3600);
        Config::set('api_proxy.endpoints', [
            'desa-aktif' => 'laporan/desa-aktif',
            'test-endpoint' => 'test/endpoint',
        ]);
        Config::set('app.databaseGabunganUrl', 'https://api.example.com');

        // Create and authenticate a test user
        $user = User::factory()->create();
        $this->actingAs($user);
    }

    /**
     * Test get method with valid endpoint and no cache.
     */
    public function test_get_with_valid_endpoint_no_cache()
    {
        Http::fake([
            'https://api.example.com/api/v1/test/endpoint*' => Http::response(['data' => 'test'], 200),
        ]);

        $response = $this->getJson('/api-proxy/get?endpoint=test-endpoint');

        $response->assertStatus(200)
            ->assertJson(['data' => 'test']);
    }

    /**
     * Test get method with cache enabled returns cached data.
     */
    public function test_get_with_cache_enabled_returns_cached_data()
    {
        $cacheKey = 'api_proxy_'.md5('test/endpoint'.json_encode([]));
        Cache::put($cacheKey, ['cached' => 'data'], 3600);

        $response = $this->getJson('/api-proxy/get?endpoint=test-endpoint&cache=true');

        $response->assertStatus(200)
            ->assertJson(['cached' => 'data']);
    }

    /**
     * Test get method caches response when cache enabled.
     */
    public function test_get_caches_response_when_cache_enabled()
    {
        Http::fake([
            'https://api.example.com/api/v1/test/endpoint*' => Http::response(['data' => 'fresh'], 200),
        ]);

        $response = $this->getJson('/api-proxy/get?endpoint=test-endpoint&cache=true');

        $response->assertStatus(200)
            ->assertJson(['data' => 'fresh']);

        $cacheKey = 'api_proxy_'.md5('test/endpoint'.json_encode([]));
        $this->assertEquals(['data' => 'fresh'], Cache::get($cacheKey));
    }

    /**
     * Test get method with API failure returns 500.
     */
    public function test_get_with_api_failure_returns_500()
    {
        Http::fake([
            'https://api.example.com/api/v1/test/endpoint*' => Http::response(null, 500),
        ]);

        $response = $this->getJson('/api-proxy/get?endpoint=test-endpoint');

        $response->assertStatus(500)
            ->assertJson(['error' => 'Gagal mengambil data dari API']);
    }

    /**
     * Test post method with valid endpoint.
     */
    public function test_post_with_valid_endpoint()
    {
        Http::fake([
            'https://api.example.com/api/v1/test/endpoint*' => Http::response(['result' => 'posted'], 200),
        ]);

        $response = $this->postJson('/api-proxy/post?endpoint=test-endpoint', ['key' => 'value']);

        $response->assertStatus(200)
            ->assertJson(['result' => 'posted']);
    }

    /**
     * Test post method with API failure returns 500.
     */
    public function test_post_with_api_failure_returns_500()
    {
        Http::fake([
            'https://api.example.com/api/v1/test/endpoint*' => Http::response(null, 500),
        ]);

        $response = $this->postJson('/api-proxy/post?endpoint=test-endpoint');

        $response->assertStatus(500)
            ->assertJson(['error' => 'Gagal mengirim data ke API']);
    }

    /**
     * Buat pengguna dalam sebuah team dengan role uji yang hanya memiliki
     * izin yang diberikan (kosong = tanpa izin apa pun).
     */
    private function penggunaDenganIzin(array $izin = []): User
    {
        $team = Team::query()->where('name', 'administrator')->first() ?? Team::first();
        setPermissionsTeamId($team->id);

        $role = Role::firstOrCreate([
            'name' => 'group-uji-'.uniqid(),
            'team_id' => $team->id,
            'guard_name' => 'web',
        ]);

        foreach ($izin as $nama) {
            $role->givePermissionTo(Permission::findOrCreate($nama, 'web'));
        }

        $user = User::factory()->create(['email' => 'proxy-'.uniqid().'@example.test']);
        $user->team()->attach($team->id);
        $user->assignRole($role);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function kunciProxy(string $endpoint, array $params = []): string
    {
        return 'api_proxy_'.md5($endpoint.json_encode($params));
    }

    /**
     * GET tidak lagi diterima untuk aksi destruktif ini (#1342).
     */
    public function test_clear_cache_via_get_returns_405()
    {
        $this->actingAs($this->penggunaDenganIzin(['pengaturan-settings-edit']));

        $this->getJson('/api-proxy/clear-cache')->assertStatus(405);
    }

    /**
     * Pengguna tanpa izin pengaturan-settings-edit ditolak dan cache tidak tersentuh (#1342).
     */
    public function test_clear_cache_without_permission_returns_403()
    {
        Cache::put($this->kunciProxy('test/endpoint'), 'data-proxy', 3600);
        Cache::put('some_key', 'data', 3600);

        $this->actingAs($this->penggunaDenganIzin());

        $this->deleteJson('/api-proxy/clear-cache')->assertStatus(403);
        $this->deleteJson('/api-proxy/clear-cache?endpoint=test-endpoint')->assertStatus(403);

        $this->assertSame('data-proxy', Cache::get($this->kunciProxy('test/endpoint')));
        $this->assertSame('data', Cache::get('some_key'));
    }

    /**
     * Hapus satu endpoint hanya menghapus kunci endpoint itu.
     */
    public function test_clear_cache_with_specific_endpoint()
    {
        Cache::put($this->kunciProxy('test/endpoint'), 'test-data', 3600);
        Cache::put($this->kunciProxy('laporan/desa-aktif'), 'endpoint-lain', 3600);
        Cache::put('some_key', 'data', 3600);

        $this->actingAs($this->penggunaDenganIzin(['pengaturan-settings-edit']));

        $response = $this->deleteJson('/api-proxy/clear-cache?endpoint=test-endpoint');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Cache cleared']);

        $this->assertNull(Cache::get($this->kunciProxy('test/endpoint')));
        $this->assertSame('endpoint-lain', Cache::get($this->kunciProxy('laporan/desa-aktif')));
        $this->assertSame('data', Cache::get('some_key'));
    }

    /**
     * Tanpa endpoint, hanya cache proxy yang dihapus, bukan Cache::flush().
     */
    public function test_clear_cache_without_endpoint_only_clears_proxy_cache()
    {
        Http::fake([
            'https://api.example.com/api/v1/*' => Http::response(['data' => 'fresh'], 200),
        ]);

        $service = app(ApiProxyService::class);
        $service->get('test/endpoint', ['cache' => true]);
        $service->get('laporan/desa-aktif', ['cache' => true, 'kode_desa' => '1234']);

        Cache::put('some_key', 'data', 3600);
        Cache::put('artikel_cache_registry', ['artikel_list_x' => true], 3600);

        $this->actingAs($this->penggunaDenganIzin(['pengaturan-settings-edit']));

        $response = $this->deleteJson('/api-proxy/clear-cache');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Cache cleared']);

        $this->assertNull(Cache::get($this->kunciProxy('test/endpoint')));
        $this->assertNull(Cache::get($this->kunciProxy('laporan/desa-aktif', ['kode_desa' => '1234'])));
        $this->assertSame('data', Cache::get('some_key'));
        $this->assertSame(['artikel_list_x' => true], Cache::get('artikel_cache_registry'));
    }

    /**
     * Test resolveEndpoint with config endpoint.
     */
    public function test_resolve_endpoint_with_config_endpoint()
    {
        $apiProxyService = $this->createMock(ApiProxyService::class);
        $controller = new ApiProxyController($apiProxyService);

        $method = new \ReflectionMethod($controller, 'resolveEndpoint');
        $method->setAccessible(true);

        $result = $method->invoke($controller, 'desa-aktif');
        $this->assertEquals('laporan/desa-aktif', $result);
    }

    /**
     * Test resolveEndpoint with direct endpoint.
     */
    public function test_resolve_endpoint_with_direct_endpoint()
    {
        $apiProxyService = $this->createMock(ApiProxyService::class);
        $controller = new ApiProxyController($apiProxyService);

        $method = new \ReflectionMethod($controller, 'resolveEndpoint');
        $method->setAccessible(true);

        $result = $method->invoke($controller, 'direct/endpoint');
        $this->assertEquals('direct/endpoint', $result);
    }
}
