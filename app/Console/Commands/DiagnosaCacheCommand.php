<?php

namespace App\Console\Commands;

use App\Services\BuildInfoService;
use App\Services\CacheDiagnosisService;
use Illuminate\Console\Command;

/**
 * Tampilkan identitas build dan status cache di CLI (issue #1344).
 */
class DiagnosaCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'openkab:diagnosa-cache
                            {--berkas : Hitung juga jumlah berkas di store cache file (bisa lambat)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tampilkan identitas build dan status cache (driver, cache framework, OPcache, proxy API)';

    /**
     * Execute the console command.
     */
    public function handle(BuildInfoService $buildInfo, CacheDiagnosisService $diagnosis): int
    {
        $build = $buildInfo->get();
        $cache = $diagnosis->get();

        $this->info('Identitas build');
        $this->table(['Item', 'Nilai'], [
            ['Versi', $build['version']],
            ['Commit', $build['commit'] ?? 'tidak diketahui'],
            ['Waktu build', $this->tanggal($build['built_at'])],
            ['Sumber', BuildInfoService::KETERANGAN_TEKNIS_SUMBER[$build['source']] ?? 'tidak diketahui'],
            ['Aset admin (build)', $this->aset($build['assets']['admin'])],
            ['Aset web (build-web)', $this->aset($build['assets']['web'])],
        ]);

        $this->info('Status cache');
        $baris = [
            ['Store / driver', $cache['driver']['store'].' / '.($cache['driver']['driver'] ?? '-')],
            ['Config cache', $this->status($cache['framework']['config'])],
            ['Route cache', $this->status($cache['framework']['route'])],
            ['Event cache', $this->status($cache['framework']['event'])],
            ['OPcache (CLI)', $this->opcache($cache['opcache'])],
            ['Cache proxy API', $cache['api_proxy']['aktif'] ? "aktif, TTL {$cache['api_proxy']['ttl']} detik" : 'tidak aktif'],
        ];

        if ($this->option('berkas')) {
            $jumlah = $diagnosis->jumlahBerkasCache();
            $baris[] = ['Berkas cache', $jumlah === null ? 'bukan driver file' : (string) $jumlah];
        }

        $this->table(['Item', 'Nilai'], $baris);

        $this->line('Catatan: OPcache di CLI terpisah dari PHP-FPM; status OPcache web ada di Pengaturan > Aplikasi.');

        return self::SUCCESS;
    }

    protected function tanggal($tanggal): string
    {
        return $tanggal ? $tanggal->format('Y-m-d H:i:s T') : 'tidak diketahui';
    }

    protected function status(bool $aktif): string
    {
        return $aktif ? 'aktif' : 'tidak aktif';
    }

    protected function aset(?array $aset): string
    {
        return $aset ? "{$aset['hash']} ({$this->tanggal($aset['updated_at'])})" : 'manifest tidak ditemukan';
    }

    protected function opcache(array $opcache): string
    {
        if (! $opcache['tersedia']) {
            return 'tidak tersedia';
        }

        if (! $opcache['aktif']) {
            return 'tidak aktif';
        }

        return "aktif ({$opcache['skrip']} skrip, {$opcache['hits']} hit, {$opcache['misses']} miss)";
    }
}
