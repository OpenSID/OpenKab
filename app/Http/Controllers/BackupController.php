<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class BackupController extends AppBaseController
{
    protected $permission = 'pengaturan-database';

    protected string $diskName = 'backups';

    private const MISSING_PASSWORD_MESSAGE = 'Backup ditolak: BACKUP_ARCHIVE_PASSWORD belum diatur di .env, '
        .'sehingga backup akan tersimpan tanpa enkripsi. Minta tim DevOps menjalankan: '
        .'(1) php artisan backup:ensure-archive-password  (2) php artisan config:clear. '
        .'Jika nilai password sudah pernah dibuat, jangan diganti, karena backup lama tidak bisa dipulihkan.';

    /**
     * Folder sementara untuk upload dan ekstraksi, di dalam storage/app/backups/temp.
     * Berada di subfolder (bukan root disk backups), sehingga tidak ikut tampil di daftar backup
     * karena listing hanya membaca file di root disk. Bukan bagian dari storage/app/public.
     */
    private const TEMP_DIR = 'app/backups/temp';

    /**
     * Entri arsip dengan tipe yang bisa dieksekusi web server (PHP, CGI, shell, konfigurasi Apache/PHP).
     * Arsip yang memuatnya ditolak sebelum apa pun disalin ke storage, termasuk ke folder publik.
     */
    private const FORBIDDEN_ENTRY_PATTERN = '/\.(php\d*|phtml|phar|pht|phps|shtml|cgi|pl|py|sh|exe|htaccess|user\.ini)(\.|\/|$)/i';

    public function index(): View
    {
        $listPermission = $this->generateListPermission();

        $backups = collect(Storage::disk($this->diskName)->files())
            ->filter(fn (string $file): bool => str_ends_with($file, '.zip'))
            ->map(fn (string $file): array => [
                'filename' => basename($file),
                'size' => Storage::disk($this->diskName)->size($file),
                'last_modified' => Storage::disk($this->diskName)->lastModified($file),
            ])
            ->sortByDesc('last_modified')
            ->values();

        return view('backup.index', compact('backups'))->with($listPermission);
    }

    public function run(): JsonResponse
    {
        // Tanpa password, arsip akan tersimpan tanpa enkripsi (berisi seluruh data dan hash password user).
        // Tolak sebelum backup dibuat, dan beri tahu pengguna langkah yang harus dilakukan DevOps.
        if (blank(config('backup.backup.password'))) {
            Log::error('Backup ditolak: BACKUP_ARCHIVE_PASSWORD belum diatur.');

            return $this->sendError(self::MISSING_PASSWORD_MESSAGE, 503);
        }

        try {
            $exitCode = Artisan::call('backup:run', [
                '--disable-notifications' => true,
            ]);

            if ($exitCode === 0) {
                Log::info('Backup database dan storage berhasil dibuat oleh '.(auth()->user()?->username ?? 'system'));

                return $this->sendSuccess('Backup berhasil dibuat.');
            }

            return $this->sendError('Backup gagal: '.Artisan::output(), 500);
        } catch (Exception $e) {
            Log::error('Backup gagal: '.$e->getMessage());

            return $this->sendError('Backup gagal: '.$e->getMessage(), 500);
        }
    }

    public function download(string $filename): BinaryFileResponse|RedirectResponse|StreamedResponse
    {
        abort_if(! $this->isValidFilename($filename), 400, 'Nama file tidak valid.');

        // Dump memuat seluruh data termasuk hash password, jadi unduh butuh hak edit, bukan sekadar read.
        Gate::authorize('pengaturan-database-edit');

        $disk = Storage::disk($this->diskName);

        abort_if(! $disk->exists($filename), 404, 'File backup tidak ditemukan.');

        Log::warning('Backup '.$filename.' diunduh oleh '.(auth()->user()?->username ?? 'system'));

        return $disk->download($filename);
    }

    public function destroy(string $filename): JsonResponse
    {
        abort_if(! $this->isValidFilename($filename), 400, 'Nama file tidak valid.');

        $disk = Storage::disk($this->diskName);

        if (! $disk->exists($filename)) {
            return $this->sendError('File backup tidak ditemukan.', 404);
        }

        $disk->delete($filename);

        Log::info('Backup '.$filename.' dihapus oleh '.(auth()->user()?->username ?? 'system'));

        return $this->sendSuccess('Backup berhasil dihapus.');
    }

    public function restore(string $filename): JsonResponse
    {
        abort_if(! $this->isValidFilename($filename), 400, 'Nama file tidak valid.');

        $disk = Storage::disk($this->diskName);

        if (! $disk->exists($filename)) {
            return $this->sendError('File backup tidak ditemukan.', 404);
        }

        return $this->restoreArchive($disk->path($filename), $filename);
    }

    public function uploadAndRestore(RestoreBackupRequest $request): JsonResponse
    {
        // Simpan ZIP langsung sebagai file biasa (bukan lewat trait upload gambar).
        // Validasi mimes:zip di RestoreBackupRequest sudah memastikan tipe dan ukuran.
        $tempDir = storage_path(self::TEMP_DIR);
        $zipName = 'upload_'.bin2hex(random_bytes(16)).'.zip';
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$zipName;

        try {
            File::ensureDirectoryExists($tempDir);
            $request->file('file')->move($tempDir, $zipName);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan file upload backup: '.$e->getMessage());

            return $this->sendError('Gagal mengupload file.', 500);
        }

        try {
            return $this->restoreArchive($zipPath, 'upload');
        } finally {
            @unlink($zipPath);
        }
    }

    /**
     * Alur restore yang aman:
     * 1. Arsip diekstrak dan divalidasi (SQL ada, berbentuk dump, dan muat di memori) SEBELUM database disentuh.
     * 2. Aplikasi masuk maintenance mode, lalu backup pengaman database dibuat.
     *    Jika backup pengaman gagal, restore dibatalkan.
     * 3. SQL dijalankan. Jika gagal, database dikembalikan dari backup pengaman.
     * 4. File storage disalin. Jika gagal, database juga dikembalikan dari backup pengaman.
     */
    private function restoreArchive(string $zipPath, string $label): JsonResponse
    {
        $tempPath = storage_path(self::TEMP_DIR.'/restore_'.uniqid());
        $maintenanceEnabled = false;

        try {
            $this->extractArchive($zipPath, $tempPath);
            $sql = $this->readSqlDump($tempPath);

            Artisan::call('down', ['--retry' => 60]);
            $maintenanceEnabled = true;

            $safetyBackup = $this->createSafetyBackup();

            $this->restoreDatabase($sql, $safetyBackup);

            try {
                $this->restoreStorageFiles($tempPath);
            } catch (Throwable $e) {
                $this->rollbackAfterFailure(
                    $safetyBackup,
                    $e,
                    'Restore storage gagal (file storage yang sudah tertimpa tidak dikembalikan otomatis)'
                );
            }

            Log::warning('Restore database dan storage dari '.$label.' oleh '.(auth()->user()?->username ?? 'system').'. Backup pengaman: '.$safetyBackup);

            return $this->sendSuccess(
                'Restore database dan storage berhasil. Backup pengaman sebelum restore: '.$safetyBackup.'.'
            );
        } catch (Throwable $e) {
            Log::error('Restore dari '.$label.' gagal: '.$e->getMessage());

            return $this->sendError('Restore gagal: '.$this->publicMessage($e), 500);
        } finally {
            $this->cleanTempDir($tempPath);

            if ($maintenanceEnabled) {
                Artisan::call('up');
            }
        }
    }

    /**
     * Pesan yang aman dikirim ke browser. Error internal (SQL, PHP) hanya dicatat di log.
     */
    private function publicMessage(Throwable $e): string
    {
        if ($e instanceof QueryException || $e instanceof \ErrorException) {
            return 'terjadi kesalahan internal, lihat log untuk detail.';
        }

        return $e->getMessage();
    }

    /**
     * Ekstrak arsip dengan validasi path dan password (BACKUP_ARCHIVE_PASSWORD).
     */
    private function extractArchive(string $zipPath, string $tempPath): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new Exception('Tidak dapat membuka file backup.');
        }

        try {
            $password = config('backup.backup.password');

            if (filled($password)) {
                $zip->setPassword($password);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);

                // Tolak hanya segmen path yang berupa "..", bukan nama yang kebetulan memuat "..".
                if (in_array('..', explode('/', $entry), true) || str_contains($entry, '\\') || str_starts_with($entry, '/')) {
                    throw new Exception('File backup tidak valid.');
                }

                if (preg_match(self::FORBIDDEN_ENTRY_PATTERN, $entry) === 1) {
                    throw new Exception('File backup berisi tipe file yang tidak diizinkan.');
                }
            }

            if (! $zip->extractTo($tempPath)) {
                throw new Exception('Gagal mengekstrak arsip. Jika backup terenkripsi, pastikan BACKUP_ARCHIVE_PASSWORD sesuai.');
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Baca dan validasi file SQL dari arsip. Dipanggil sebelum database disentuh.
     */
    private function readSqlDump(string $tempPath): string
    {
        $sqlFile = $this->findSqlFile($tempPath);

        if ($sqlFile === null) {
            throw new Exception('File SQL backup tidak ditemukan dalam arsip.');
        }

        $size = filesize($sqlFile);

        if ($size === false || $size > $this->sqlSizeLimit()) {
            throw new Exception('File SQL backup terlalu besar untuk dipulihkan lewat browser. Gunakan perintah artisan atau naikkan memory_limit.');
        }

        $sql = file_get_contents($sqlFile);

        if ($sql === false || trim($sql) === '') {
            throw new Exception('File SQL backup kosong atau tidak dapat dibaca.');
        }

        if (preg_match('/CREATE TABLE|INSERT INTO/i', $sql) !== 1) {
            throw new Exception('File SQL backup tidak valid (tidak berisi definisi atau data tabel).');
        }

        return $sql;
    }

    /**
     * Batas ukuran SQL: setengah dari memory_limit, karena isi file dimuat utuh ke memori.
     */
    private function sqlSizeLimit(): int
    {
        $limit = $this->iniToBytes((string) ini_get('memory_limit'));

        return $limit < 0 ? PHP_INT_MAX : intdiv($limit, 2);
    }

    private function iniToBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * Buat backup database pengaman sebelum restore. Mengembalikan nama file-nya.
     */
    private function createSafetyBackup(): string
    {
        $before = $this->listZipFiles();

        $exitCode = Artisan::call('backup:run', [
            '--only-db' => true,
            '--disable-notifications' => true,
        ]);

        if ($exitCode !== 0) {
            throw new Exception('Gagal membuat backup pengaman sebelum restore. Restore dibatalkan.');
        }

        $created = array_values(array_diff($this->listZipFiles(), $before));

        if ($created === []) {
            throw new Exception('Backup pengaman sebelum restore tidak ditemukan. Restore dibatalkan.');
        }

        return basename($created[0]);
    }

    private function listZipFiles(): array
    {
        return collect(Storage::disk($this->diskName)->files())
            ->filter(fn (string $file): bool => str_ends_with($file, '.zip'))
            ->values()
            ->all();
    }

    private function restoreDatabase(string $sql, string $safetyBackup): void
    {
        try {
            DB::unprepared($sql);
        } catch (Throwable $e) {
            $this->rollbackAfterFailure($safetyBackup, $e, 'SQL gagal dijalankan');
        }
    }

    /**
     * Kembalikan database dari backup pengaman lalu melempar exception yang menjelaskan hasilnya.
     * Detail teknis hanya dicatat di log.
     */
    private function rollbackAfterFailure(string $safetyBackup, Throwable $cause, string $context): never
    {
        Log::error($context.': '.$cause->getMessage());

        try {
            $this->rollbackDatabase($safetyBackup);
        } catch (Throwable $rollbackError) {
            Log::critical('Rollback otomatis gagal dari '.$safetyBackup.': '.$rollbackError->getMessage());

            throw new Exception($context.' dan rollback otomatis juga gagal. Pulihkan database manual dari '.$safetyBackup.'.');
        }

        throw new Exception($context.'. Database sudah dikembalikan ke kondisi sebelum restore.');
    }

    private function rollbackDatabase(string $safetyBackup): void
    {
        $zipPath = Storage::disk($this->diskName)->path($safetyBackup);
        $tempPath = storage_path(self::TEMP_DIR.'/rollback_'.uniqid());

        try {
            $this->extractArchive($zipPath, $tempPath);
            DB::unprepared($this->readSqlDump($tempPath));
        } finally {
            $this->cleanTempDir($tempPath);
        }
    }

    private function restoreStorageFiles(string $tempPath): void
    {
        $storageSource = $tempPath.'/storage/app';

        if (! is_dir($storageSource)) {
            Log::info('Direktori storage/app tidak ditemukan dalam backup, melewati.');

            return;
        }

        $target = storage_path('app');

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($storageSource, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $relativePath = substr($file->getRealPath(), strlen($storageSource));
            $destPath = $target.$relativePath;

            if ($file->isDir()) {
                if (! is_dir($destPath) && ! mkdir($destPath, 0755, true) && ! is_dir($destPath)) {
                    throw new Exception('Gagal membuat folder storage: '.$relativePath);
                }
            } elseif (! copy($file->getRealPath(), $destPath)) {
                throw new Exception('Gagal menyalin file storage: '.$relativePath);
            }
        }
    }

    private function findSqlFile(string $tempPath): ?string
    {
        $sqlFiles = glob($tempPath.'/*.sql');

        if (! empty($sqlFiles)) {
            return $sqlFiles[0];
        }

        $dumperFiles = glob($tempPath.'/db-dumps/*.sql');

        if (! empty($dumperFiles)) {
            return $dumperFiles[0];
        }

        $nestedDumperFiles = glob($tempPath.'/*/db-dumps/*.sql');

        if (! empty($nestedDumperFiles)) {
            return $nestedDumperFiles[0];
        }

        return null;
    }

    private function cleanTempDir(string $tempPath): void
    {
        if (! is_dir($tempPath)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($tempPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }

        @rmdir($tempPath);
    }

    private function isValidFilename(string $filename): bool
    {
        return preg_match('/^[\w\.\-]+\.zip$/', $filename) === 1
            && ! str_contains($filename, '..')
            && ! str_contains($filename, '/');
    }
}
