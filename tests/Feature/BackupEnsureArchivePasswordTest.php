<?php

namespace Tests\Feature;

use App\Console\Commands\BackupEnsureArchivePassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupEnsureArchivePasswordTest extends TestCase
{
    use DatabaseTransactions;

    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        // Pakai file .env sementara: file .env asli tidak boleh tersentuh oleh test.
        $this->envPath = storage_path('app/backups/temp/test_env_'.uniqid());
        File::ensureDirectoryExists(dirname($this->envPath));
    }

    protected function tearDown(): void
    {
        @unlink($this->envPath);

        parent::tearDown();
    }

    public function test_adds_password_when_key_is_missing(): void
    {
        File::put($this->envPath, "APP_NAME=OpenKab\nDB_DATABASE=openkab\n");

        $changed = BackupEnsureArchivePassword::ensure($this->envPath);

        $contents = File::get($this->envPath);
        $this->assertTrue($changed);
        $this->assertStringContainsString("APP_NAME=OpenKab\nDB_DATABASE=openkab\n", $contents);
        $this->assertMatchesRegularExpression('/^BACKUP_ARCHIVE_PASSWORD=[0-9a-f]{64}$/m', $contents);
    }

    public function test_fills_password_when_key_exists_but_is_empty(): void
    {
        File::put($this->envPath, "BACKUP_ARCHIVE_PASSWORD=\nAPP_NAME=OpenKab\n");

        $changed = BackupEnsureArchivePassword::ensure($this->envPath);

        $contents = File::get($this->envPath);
        $this->assertTrue($changed);
        $this->assertSame(1, substr_count($contents, 'BACKUP_ARCHIVE_PASSWORD='));
        $this->assertMatchesRegularExpression('/^BACKUP_ARCHIVE_PASSWORD=[0-9a-f]{64}$/m', $contents);
        $this->assertStringContainsString("APP_NAME=OpenKab\n", $contents);
    }

    public function test_never_overwrites_existing_password(): void
    {
        $original = "APP_NAME=OpenKab\nBACKUP_ARCHIVE_PASSWORD=nilai-yang-sudah-ada\n";
        File::put($this->envPath, $original);

        $changed = BackupEnsureArchivePassword::ensure($this->envPath);

        $this->assertFalse($changed);
        $this->assertSame($original, File::get($this->envPath));
    }

    public function test_is_idempotent(): void
    {
        File::put($this->envPath, "APP_NAME=OpenKab\n");

        $this->assertTrue(BackupEnsureArchivePassword::ensure($this->envPath));
        $afterFirst = File::get($this->envPath);

        $this->assertFalse(BackupEnsureArchivePassword::ensure($this->envPath));
        $this->assertSame($afterFirst, File::get($this->envPath));
    }
}
