<?php

namespace App\Console\Commands;

use App\Services\BuildInfoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Catat identitas build (versi, commit, waktu build) saat deploy (issue #1344).
 */
class BuildInfoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'openkab:build-info
                            {--commit= : SHA commit rilis (7-40 karakter heksadesimal); bila kosong dibaca dari .git}
                            {--hapus : Hapus berkas identitas build}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Catat identitas build (versi, commit, waktu build) untuk ditampilkan di Pengaturan Aplikasi; jalankan setiap deploy';

    /**
     * Execute the console command.
     */
    public function handle(BuildInfoService $buildInfo): int
    {
        $path = $buildInfo->buildFilePath();

        if ($this->option('hapus')) {
            File::delete($path);
            $this->info('Berkas identitas build dihapus.');

            return self::SUCCESS;
        }

        $commit = $this->option('commit');

        if ($commit !== null) {
            $commit = strtolower(trim($commit));

            if (! BuildInfoService::isValidCommit($commit)) {
                $this->error('Nilai --commit harus berupa SHA heksadesimal 7-40 karakter.');

                return self::INVALID;
            }
        } else {
            $commit = $buildInfo->gitCommit();

            if ($commit === null) {
                $this->warn('Commit tidak ditemukan di .git; gunakan --commit=<sha>. Berkas tetap ditulis tanpa commit.');
            }
        }

        $data = [
            'version' => $buildInfo->version(),
            'commit' => $commit,
            'built_at' => now()->toIso8601String(),
        ];

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);

        $this->info("Identitas build ditulis: {$data['version']} ({$this->tampilkan($commit)}) pada {$data['built_at']}");

        return self::SUCCESS;
    }

    protected function tampilkan(?string $commit): string
    {
        return $commit ? substr($commit, 0, 7) : 'commit tidak diketahui';
    }
}
