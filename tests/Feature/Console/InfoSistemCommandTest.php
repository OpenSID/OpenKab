<?php

namespace Tests\Feature\Console;

use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * openkab:build-info dan openkab:diagnosa-cache (#1344).
 */
class InfoSistemCommandTest extends TestCase
{
    private string $dir;

    private BuildInfoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/build-cmd-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        $this->service = new BuildInfoService($this->dir, 'v2612.0.1');
        $this->app->instance(BuildInfoService::class, $this->service);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    #[Test]
    public function menulis_berkas_identitas_build_dengan_commit_dari_opsi(): void
    {
        $this->artisan('openkab:build-info', ['--commit' => 'ABC1234DEF'])
            ->expectsOutputToContain('v2612.0.1 (abc1234)')
            ->assertSuccessful();

        $data = json_decode(File::get($this->service->buildFilePath()), true);

        $this->assertSame('v2612.0.1', $data['version']);
        $this->assertSame('abc1234def', $data['commit']);
        $this->assertNotEmpty($data['built_at']);
        $this->assertSame(BuildInfoService::SUMBER_BUILD, $this->service->get()['source']);
    }

    #[Test]
    public function mengambil_commit_dari_git_bila_opsi_commit_kosong(): void
    {
        File::ensureDirectoryExists($this->dir.'/.git');
        File::put($this->dir.'/.git/HEAD', str_repeat('ab', 20));

        $this->artisan('openkab:build-info')->assertSuccessful();

        $this->assertSame(str_repeat('ab', 20), json_decode(File::get($this->service->buildFilePath()), true)['commit']);
    }

    #[Test]
    public function menolak_nilai_commit_yang_tidak_valid(): void
    {
        $this->artisan('openkab:build-info', ['--commit' => 'abc; rm -rf /'])
            ->expectsOutputToContain('SHA heksadesimal')
            ->assertExitCode(2);

        $this->assertFileDoesNotExist($this->service->buildFilePath());
    }

    #[Test]
    public function menghapus_berkas_identitas_build_dengan_opsi_hapus(): void
    {
        $this->artisan('openkab:build-info', ['--commit' => 'abc1234'])->assertSuccessful();
        $this->artisan('openkab:build-info', ['--hapus' => true])->assertSuccessful();

        $this->assertFileDoesNotExist($this->service->buildFilePath());
    }

    #[Test]
    public function menampilkan_diagnosis_cache_di_cli(): void
    {
        config(['cache.default' => 'array', 'api_proxy.cache_ttl' => 3600]);
        $this->artisan('openkab:build-info', ['--commit' => 'abc1234'])->assertSuccessful();

        $this->artisan('openkab:diagnosa-cache', ['--berkas' => true])
            ->expectsOutputToContain('abc1234')
            ->expectsOutputToContain('php artisan openkab:build-info')
            ->expectsOutputToContain('array / array')
            ->expectsOutputToContain('TTL 3600 detik')
            ->expectsOutputToContain('bukan driver file')
            ->assertSuccessful();
    }
}
