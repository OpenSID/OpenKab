<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Mengisi BACKUP_ARCHIVE_PASSWORD di .env bila belum ada atau masih kosong.
 *
 * Sengaja bukan migrasi: migrasi hanya mengubah database, sehingga tidak bisa dan tidak
 * seharusnya menulis file .env. Command ini idempoten dan tidak pernah menimpa nilai yang sudah ada.
 */
class BackupEnsureArchivePassword extends Command
{
    protected const KEY = 'BACKUP_ARCHIVE_PASSWORD';

    /**
     * @var string
     */
    protected $signature = 'backup:ensure-archive-password';

    /**
     * @var string
     */
    protected $description = 'Buat BACKUP_ARCHIVE_PASSWORD di .env jika belum ada atau kosong';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();

        if (! File::exists($envPath)) {
            $this->error('File .env tidak ditemukan. Salin .env.example ke .env terlebih dahulu.');

            return self::FAILURE;
        }

        if (self::ensure($envPath)) {
            $this->info('BACKUP_ARCHIVE_PASSWORD dibuat di .env. Nilainya tidak ditampilkan; lihat langsung di file tersebut dan simpan di tempat aman.');
            $this->line('Jalankan php artisan config:clear agar nilai baru terbaca.');
        } else {
            $this->info('BACKUP_ARCHIVE_PASSWORD sudah terisi, tidak ada perubahan.');
        }

        return self::SUCCESS;
    }

    /**
     * Mengembalikan true jika file diubah, false jika nilai sudah ada.
     */
    public static function ensure(string $envPath): bool
    {
        $contents = File::get($envPath);
        $pattern = '/^'.preg_quote(self::KEY, '/').'=(.*)$/m';

        if (preg_match($pattern, $contents, $match) === 1) {
            if (trim($match[1], " \t\"'\r") !== '') {
                return false;
            }

            // Baris ada tapi kosong: isi nilainya di baris itu juga.
            $contents = preg_replace($pattern, self::KEY.'='.self::generate(), $contents, 1);
        } else {
            $contents = rtrim($contents, "\r\n")."\n\n# Backup Database & Storage\n".self::KEY.'='.self::generate()."\n";
        }

        File::put($envPath, $contents, true);

        return true;
    }

    protected static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }
}
