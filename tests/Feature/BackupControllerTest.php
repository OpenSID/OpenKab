<?php

namespace Tests\Feature;

use App\Http\Controllers\BackupController;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\BaseTestCase;

class BackupControllerTest extends BaseTestCase
{
    private string $diskName = 'backups';

    public function setUp(): void
    {
        parent::setUp();

        Storage::fake($this->diskName);

        // EasyAuthorize mengecek ability pengaturan-database-{read,write,edit,delete}.
        // Berikan ke user test agar route backup bisa diakses. Dirollback oleh DatabaseTransactions.
        $user = auth()->user();
        // Teams aktif (config/permission.php): pakai team yang ada, bukan ID hardcode (lihat DasborPermissionTest).
        $team = Team::query()->where('name', 'administrator')->first() ?? Team::first();
        setPermissionsTeamId($team->id);
        foreach (['read', 'write', 'edit', 'delete'] as $action) {
            $user->givePermissionTo(Permission::findOrCreate('pengaturan-database-'.$action, 'web'));
        }
    }

    public function test_can_view_backup_index_page(): void
    {
        $response = $this->get(route('backup.index'));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertViewIs('backup.index');
        $response->assertSee('Backup Database');
    }

    public function test_can_run_backup_successfully(): void
    {
        config(['backup.backup.password' => 'test-password']);

        Artisan::shouldReceive('call')
            ->once()
            ->with('backup:run', ['--disable-notifications' => true])
            ->andReturn(0);

        $response = $this->postJson(route('backup.store'));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertJson([
            'success' => true,
            'message' => 'Backup berhasil dibuat.',
        ]);
    }

    public function test_run_backup_returns_error_on_failure(): void
    {
        config(['backup.backup.password' => 'test-password']);

        Artisan::shouldReceive('call')
            ->once()
            ->with('backup:run', ['--disable-notifications' => true])
            ->andReturn(1);

        Artisan::shouldReceive('output')
            ->once()
            ->andReturn('Database dump failed');

        $response = $this->postJson(route('backup.store'));

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_can_download_backup_file(): void
    {
        $filename = 'test-backup-2026-07-03-12-00-00.zip';

        Storage::disk($this->diskName)->put($filename, 'fake-backup-content');

        $response = $this->get(route('backup.show', $filename));

        $response->assertStatus(Response::HTTP_OK);
    }

    public function test_download_nonexistent_backup_returns_404(): void
    {
        $response = $this->get(route('backup.show', 'nonexistent.zip'));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_download_with_invalid_filename_returns_400(): void
    {
        $response = $this->get(route('backup.show', 'test..backup.zip'));

        $response->assertStatus(Response::HTTP_BAD_REQUEST);
    }

    public function test_can_delete_backup_file(): void
    {
        $filename = 'test-backup-2026-07-03-12-00-00.zip';

        Storage::disk($this->diskName)->put($filename, 'fake-backup-content');

        $response = $this->deleteJson(route('backup.destroy', $filename));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertJson([
            'success' => true,
            'message' => 'Backup berhasil dihapus.',
        ]);

        Storage::disk($this->diskName)->assertMissing($filename);
    }

    public function test_delete_nonexistent_backup_returns_404(): void
    {
        $response = $this->deleteJson(route('backup.destroy', 'nonexistent.zip'));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_delete_with_invalid_filename_returns_400(): void
    {
        $response = $this->deleteJson(route('backup.destroy', 'test..backup.zip'));

        $response->assertStatus(Response::HTTP_BAD_REQUEST);
    }

    public function test_index_page_shows_backup_files(): void
    {
        Storage::disk($this->diskName)->put('backup-1.zip', 'content-1');
        Storage::disk($this->diskName)->put('backup-2.zip', 'content-2');

        $response = $this->get(route('backup.index'));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertViewIs('backup.index');
        $response->assertSee('backup-1.zip');
        $response->assertSee('backup-2.zip');
    }

    public function test_index_page_ignores_non_zip_files(): void
    {
        Storage::disk($this->diskName)->put('backup-1.zip', 'content-1');
        Storage::disk($this->diskName)->put('notes.txt', 'not-a-backup');

        $response = $this->get(route('backup.index'));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertSee('backup-1.zip');
        $response->assertDontSee('notes.txt');
    }

    public function test_backup_files_stored_on_correct_disk(): void
    {
        $filename = 'backup-2026-07-04-12-00-00.zip';

        Storage::disk($this->diskName)->put($filename, 'fake-backup-content');

        Storage::disk($this->diskName)->assertExists($filename);

        $backups = collect(Storage::disk($this->diskName)->files())
            ->filter(fn (string $file): bool => str_ends_with($file, '.zip'))
            ->values();

        $this->assertCount(1, $backups);
        $this->assertStringEndsWith('.zip', $backups[0]);
    }

    public function test_backup_index_reads_from_backups_disk(): void
    {
        Storage::disk($this->diskName)->put('disk-backup.zip', 'content');
        Storage::disk('local')->put('local-backup.zip', 'content');

        $response = $this->get(route('backup.index'));

        $response->assertSee('disk-backup.zip');
        $response->assertDontSee('local-backup.zip');
    }

    public function test_backup_index_returns_correct_file_metadata(): void
    {
        Storage::disk($this->diskName)->put('backup-test.zip', 'content');

        $response = $this->get(route('backup.index'));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertViewHas('backups', function ($backups) {
            $this->assertCount(1, $backups);
            $this->assertEquals('backup-test.zip', $backups[0]['filename']);
            $this->assertArrayHasKey('size', $backups[0]);
            $this->assertArrayHasKey('last_modified', $backups[0]);

            return true;
        });
    }

    public function test_find_sql_file_with_flat_db_dumps_structure(): void
    {
        $tempPath = storage_path('app/backups/test_find_sql_'.uniqid());
        mkdir($tempPath.'/db-dumps', 0755, true);
        touch($tempPath.'/db-dumps/mysql-database.sql');

        $controller = App::make(BackupController::class);
        $reflection = new \ReflectionMethod($controller, 'findSqlFile');
        $result = $reflection->invoke($controller, $tempPath);

        $this->assertNotNull($result);
        $this->assertStringEndsWith('mysql-database.sql', $result);

        $this->cleanDir($tempPath);
    }

    public function test_find_sql_file_with_nested_db_dumps_structure(): void
    {
        $tempPath = storage_path('app/backups/test_find_sql_'.uniqid());
        mkdir($tempPath.'/backup-dir/db-dumps', 0755, true);
        touch($tempPath.'/backup-dir/db-dumps/mysql-database.sql');

        $controller = App::make(BackupController::class);
        $reflection = new \ReflectionMethod($controller, 'findSqlFile');
        $result = $reflection->invoke($controller, $tempPath);

        $this->assertNotNull($result);
        $this->assertStringEndsWith('mysql-database.sql', $result);

        $this->cleanDir($tempPath);
    }

    public function test_find_sql_file_returns_null_when_sql_missing(): void
    {
        $tempPath = storage_path('app/backups/test_find_sql_'.uniqid());
        mkdir($tempPath, 0755, true);

        $controller = App::make(BackupController::class);
        $reflection = new \ReflectionMethod($controller, 'findSqlFile');
        $result = $reflection->invoke($controller, $tempPath);

        $this->assertNull($result);

        rmdir($tempPath);
    }

    public function test_upload_restore_rejects_non_zip_file(): void
    {
        $response = $this->postJson(route('backup.upload'), [
            'file' => UploadedFile::fake()->create('backup.txt', 10, 'text/plain'),
        ]);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function test_upload_restore_does_not_validate_zip_as_image(): void
    {
        // Mencegah regresi: ZIP tidak boleh diperlakukan sebagai gambar (pesan "Only JPG, PNG, and GIF").
        Artisan::shouldReceive('call')->never();

        $response = $this->postJson(route('backup.upload'), [
            'file' => UploadedFile::fake()->createWithContent('backup.zip', $this->makeZipBytes([
                'db-dumps/mysql-database.sql' => 'hello world',
            ])),
        ]);

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonMissing(['message' => 'Only JPG, PNG, and GIF are permitted.']);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('tidak valid', $response->json('message'));
    }

    public function test_restore_rejects_archive_without_valid_sql_before_touching_database(): void
    {
        Artisan::shouldReceive('call')->never();

        $this->putZipOnBackupsDisk('no-sql.zip', ['readme.txt' => 'tidak ada sql']);

        $response = $this->postJson(route('backup.update', 'no-sql.zip'));

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonFragment(['success' => false]);
    }

    public function test_restore_of_encrypted_archive_without_password_fails_clearly(): void
    {
        Artisan::shouldReceive('call')->never();
        config(['backup.backup.password' => null]);

        $this->putZipOnBackupsDisk('encrypted.zip', [
            'db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);',
        ], 'secret-pass');

        $response = $this->postJson(route('backup.update', 'encrypted.zip'));

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('BACKUP_ARCHIVE_PASSWORD', $response->json('message'));
    }

    public function test_restore_of_encrypted_archive_with_password_extracts_then_aborts_when_safety_backup_fails(): void
    {
        config(['backup.backup.password' => 'secret-pass']);

        // Extraction berhasil dengan password, maintenance mode aktif, lalu backup pengaman gagal.
        // Database tidak boleh disentuh: SQL tidak dijalankan dan restore dibatalkan.
        Artisan::shouldReceive('call')->with('down', ['--retry' => 60])->andReturn(0);
        Artisan::shouldReceive('call')->with('up')->andReturn(0);
        Artisan::shouldReceive('call')
            ->once()
            ->with('backup:run', ['--only-db' => true, '--disable-notifications' => true])
            ->andReturn(1);
        Artisan::shouldReceive('output')->andReturn('gagal');

        $this->putZipOnBackupsDisk('encrypted.zip', [
            'db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);',
        ], 'secret-pass');

        $response = $this->postJson(route('backup.update', 'encrypted.zip'));

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('Gagal membuat backup pengaman', $response->json('message'));
    }

    public function test_failed_sql_rolls_back_database_from_safety_backup_without_leaking_sql_error(): void
    {
        config(['backup.backup.password' => null]);
        $this->mockRestoreWithSafetyBackup();

        $this->putZipOnBackupsDisk('source.zip', ['db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);']);

        // Panggilan pertama (SQL restore) gagal, panggilan kedua (rollback dari backup pengaman) berhasil.
        $calls = 0;
        DB::shouldReceive('unprepared')
            ->twice()
            ->andReturnUsing(function () use (&$calls) {
                $calls++;

                if ($calls === 1) {
                    throw new \RuntimeException('SQL syntax error near DELETE FROM users');
                }

                return true;
            });

        $response = $this->postJson(route('backup.update', 'source.zip'));

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('Database sudah dikembalikan', $response->json('message'));
        $this->assertStringNotContainsString('DELETE FROM', $response->json('message'));
        $this->assertSame(2, $calls, 'Rollback harus dijalankan setelah SQL gagal.');
    }

    public function test_failed_storage_copy_rolls_back_database(): void
    {
        config(['backup.backup.password' => null]);
        $this->mockRestoreWithSafetyBackup();

        // Blokir folder tujuan: sebuah file di jalur folder yang akan dibuat membuat mkdir gagal.
        $blocked = storage_path('app/blocked-restore-test');
        file_put_contents($blocked, 'ganjal');

        try {
            $this->putZipOnBackupsDisk('source.zip', [
                'db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);',
                'storage/app/blocked-restore-test/file.txt' => 'isi',
            ]);

            DB::shouldReceive('unprepared')->twice()->andReturn(true);

            $response = $this->postJson(route('backup.update', 'source.zip'));

            $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
            $response->assertJsonFragment(['success' => false]);
            $this->assertStringContainsString('Restore storage gagal', $response->json('message'));
            $this->assertStringContainsString('Database sudah dikembalikan', $response->json('message'));
        } finally {
            @unlink($blocked);
        }
    }

    /**
     * Mock Artisan dan DB untuk alur restore: maintenance mode, backup pengaman (menulis safety.zip
     * ke disk), dan DB::unprepared. Tidak ada SQL nyata yang dijalankan.
     */
    private function mockRestoreWithSafetyBackup(): void
    {
        Artisan::shouldReceive('call')->with('down', ['--retry' => 60])->andReturn(0);
        Artisan::shouldReceive('call')->with('up')->andReturn(0);
        Artisan::shouldReceive('call')
            ->with('backup:run', ['--only-db' => true, '--disable-notifications' => true])
            ->andReturnUsing(function () {
                $this->putZipOnBackupsDisk('safety.zip', ['db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);']);

                return 0;
            });
    }

    public function test_restore_rejects_archive_with_executable_entries(): void
    {
        Artisan::shouldReceive('call')->never();

        $cases = [
            'storage/app/public/shell.php',
            'storage/app/public/shell.php.jpg',
            'storage/app/public/.htaccess',
            'storage/app/public/.user.ini',
        ];

        foreach ($cases as $i => $entry) {
            $filename = "malicious-{$i}.zip";
            $this->putZipOnBackupsDisk($filename, [
                'db-dumps/mysql-database.sql' => 'CREATE TABLE t (id INT);',
                $entry => '<?php echo "x";',
            ]);

            $response = $this->postJson(route('backup.update', $filename));

            $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
            $this->assertStringContainsString('tidak diizinkan', $response->json('message'), $entry);
            $this->assertFileDoesNotExist(storage_path('app/public/shell.php'));
        }
    }

    public function test_run_backup_is_refused_when_archive_password_is_missing(): void
    {
        config(['backup.backup.password' => null]);
        Artisan::shouldReceive('call')->never();

        $response = $this->postJson(route('backup.store'));

        $response->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('BACKUP_ARCHIVE_PASSWORD', $response->json('message'));
        $this->assertStringContainsString('php artisan backup:ensure-archive-password', $response->json('message'));
        $this->assertStringContainsString('php artisan config:clear', $response->json('message'));
    }

    public function test_run_backup_is_refused_when_archive_password_is_blank(): void
    {
        config(['backup.backup.password' => '   ']);
        Artisan::shouldReceive('call')->never();

        $response = $this->postJson(route('backup.store'));

        $response->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE);
    }

    public function test_download_requires_edit_permission(): void
    {
        // User baru dengan izin read saja, tanpa role. Jangan mencabut izin dari user admin:
        // di CI, izin edit bisa datang dari role administrator, dan revokePermissionTo tidak menghapusnya.
        $team = Team::query()->where('name', 'administrator')->first() ?? Team::first();
        setPermissionsTeamId($team->id);

        $reader = User::factory()->create();
        $reader->team()->attach($team->id);
        $reader->givePermissionTo(Permission::findOrCreate('pengaturan-database-read', 'web'));
        $this->actingAsAdmin($reader);

        Storage::disk($this->diskName)->put('dump.zip', 'fake-backup-content');

        $response = $this->get(route('backup.show', 'dump.zip'));

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    private function putZipOnBackupsDisk(string $filename, array $entries, ?string $password = null): void
    {
        $disk = Storage::disk($this->diskName);
        File::ensureDirectoryExists(dirname($disk->path($filename)));
        file_put_contents($disk->path($filename), $this->makeZipBytes($entries, $password));
    }

    private function makeZipBytes(array $entries, ?string $password = null): string
    {
        $tmp = storage_path('app/backups/temp/test_'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($tmp));

        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($password !== null) {
            $zip->setPassword($password);
        }

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);

            if ($password !== null) {
                $zip->setEncryptionName($name, \ZipArchive::EM_AES_256);
            }
        }

        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private function cleanDir(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }

        @rmdir($path);
    }
}
