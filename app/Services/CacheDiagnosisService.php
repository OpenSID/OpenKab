<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Ringkasan status cache untuk halaman Pengaturan > Aplikasi dan command
 * `openkab:diagnosa-cache` (issue #1344).
 *
 * Hanya nama driver, status, dan angka agregat yang dikembalikan: tidak ada
 * kredensial, host, path server, prefix, maupun nama kunci cache mentah.
 *
 * Diadaptasi dari OpenSID/OpenDK#1886, tanpa ringkasan tabel `cache_keys`
 * (OpenKab tidak memilikinya) dan ditambah ringkasan cache proxy API.
 */
class CacheDiagnosisService
{
    /**
     * @return array{driver: array, framework: array, opcache: array, api_proxy: array}
     */
    public function get(): array
    {
        return [
            'driver' => $this->driver(),
            'framework' => $this->frameworkCache(),
            'opcache' => $this->opcache(),
            'api_proxy' => $this->apiProxy(),
        ];
    }

    /**
     * @return array{store: string, driver: ?string}
     */
    public function driver(): array
    {
        $store = (string) config('cache.default');

        return [
            'store' => $store,
            'driver' => config("cache.stores.{$store}.driver"),
        ];
    }

    /**
     * @return array{config: bool, route: bool, event: bool}
     */
    public function frameworkCache(): array
    {
        return [
            'config' => app()->configurationIsCached(),
            'route' => app()->routesAreCached(),
            'event' => app()->eventsAreCached(),
        ];
    }

    /**
     * @return array{tersedia: bool, aktif: bool, validate_timestamps?: bool, revalidate_freq?: int, skrip?: int, hits?: int, misses?: int, memori_terpakai?: int}
     */
    public function opcache(): array
    {
        if (! function_exists('opcache_get_status')) {
            return ['tersedia' => false, 'aktif' => false];
        }

        // false = tanpa daftar skrip, sehingga path berkas server tidak ikut terbaca.
        $status = @opcache_get_status(false);

        if (! is_array($status) || empty($status['opcache_enabled'])) {
            return ['tersedia' => true, 'aktif' => false];
        }

        return [
            'tersedia' => true,
            'aktif' => true,
            // validate_timestamps=0 berarti berkas PHP baru dibaca setelah PHP-FPM dimuat ulang.
            'validate_timestamps' => (bool) ini_get('opcache.validate_timestamps'),
            'revalidate_freq' => (int) ini_get('opcache.revalidate_freq'),
            'skrip' => (int) ($status['opcache_statistics']['num_cached_scripts'] ?? 0),
            'hits' => (int) ($status['opcache_statistics']['hits'] ?? 0),
            'misses' => (int) ($status['opcache_statistics']['misses'] ?? 0),
            'memori_terpakai' => (int) ($status['memory_usage']['used_memory'] ?? 0),
        ];
    }

    /**
     * Cache respons proxy API database gabungan (`config/api_proxy.php`).
     *
     * @return array{aktif: bool, ttl: int}
     */
    public function apiProxy(): array
    {
        return [
            'aktif' => (bool) config('api_proxy.enabled', true),
            'ttl' => (int) config('api_proxy.cache_ttl', 0),
        ];
    }

    /**
     * Jumlah berkas di direktori store cache file; null bila driver bukan file.
     * Bisa lambat untuk cache besar, jadi hanya dipakai dari command.
     */
    public function jumlahBerkasCache(): ?int
    {
        $store = config('cache.default');

        if (config("cache.stores.{$store}.driver") !== 'file') {
            return null;
        }

        $path = (string) config("cache.stores.{$store}.path");

        return is_dir($path) ? count(File::allFiles($path)) : 0;
    }
}
