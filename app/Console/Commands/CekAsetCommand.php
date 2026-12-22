<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pemeriksaan pasca-deploy bahwa HTML yang disajikan merujuk aset build rilis
 * yang terpasang dan semua aset di manifest dapat diunduh (issue #1344).
 *
 * - Halaman login (selalu publik) memuat aset `build` (layout AdminLTE).
 * - Beranda memuat aset `build-web` bila situs web aktif; bila situs web
 *   nonaktif beranda dialihkan (WebsiteEnable) dan cukup dicatat sebagai info.
 *
 * URL hanya diambil dari opsi CLI atau APP_URL, tidak pernah dari request web.
 * Diadaptasi dari OpenSID/OpenDK#1886.
 */
class CekAsetCommand extends Command
{
    /**
     * Direktori build Vite di public/.
     */
    public const DIREKTORI_BUILD = ['build', 'build-web'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'openkab:cek-aset
                            {--url= : URL dasar instalasi yang diperiksa; default APP_URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa pasca-deploy bahwa HTML login/beranda merujuk aset build terbaru dan semua aset di manifest dapat diunduh';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $scheme = parse_url($base, PHP_URL_SCHEME);

        if (filter_var($base, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            $this->error('URL tidak valid; gunakan --url=http(s)://alamat-instalasi.');

            return self::INVALID;
        }

        $manifests = $this->manifests();

        if ($manifests === []) {
            $this->error('Tidak ada manifest build di public/. Jalankan build aset terlebih dulu.');

            return self::FAILURE;
        }

        $masalah = [];
        $diperiksa = [];

        // 1. HTML login (wajib) dan beranda (bila situs web aktif) harus merujuk
        //    berkas yang tercantum di manifest rilis ini.
        foreach (['/login' => 'Halaman login', '/' => 'Beranda'] as $halaman => $label) {
            $response = $this->request('get', $base.$halaman, ikutiPengalihan: $halaman === '/login');

            if ($response !== null && $response->redirect()) {
                $this->line("{$label} dialihkan ke {$response->header('Location')} (situs web nonaktif); dilewati.");

                continue;
            }

            if ($response === null || ! $response->successful()) {
                $masalah[] = "{$label} tidak dapat dimuat (".($response?->status() ?? 'tidak terhubung')."): {$base}{$halaman}";

                continue;
            }

            $asetHtml = $this->assetUrls($response->body(), $base);

            if ($asetHtml === []) {
                $this->line("{$label} tidak memuat aset build ber-hash.");
            }

            foreach ($asetHtml as $url => [$direktori, $berkas]) {
                if (! isset($manifests[$direktori])) {
                    $masalah[] = "Manifest {$direktori} tidak ditemukan untuk aset: {$url}";
                } elseif (! isset($manifests[$direktori][$berkas])) {
                    $masalah[] = "Aset basi (tidak ada di manifest rilis): {$url}";
                } else {
                    $diperiksa[$url] = true;
                }
            }
        }

        // 2. Semua berkas di manifest harus tersaji. Halaman admin hanya bisa diambil
        //    setelah login, jadi asetnya diperiksa langsung dari manifest.
        foreach ($manifests as $direktori => $berkas) {
            foreach (array_keys($berkas) as $file) {
                $diperiksa["{$base}/{$direktori}/{$file}"] = true;
            }
        }

        foreach (array_keys($diperiksa) as $url) {
            $response = $this->request('head', $url);

            if ($response?->status() === 405) {
                $response = $this->request('get', $url);
            }

            if ($response === null || ! $response->successful()) {
                $masalah[] = 'Aset tidak dapat diunduh ('.($response?->status() ?? 'tidak terhubung')."): {$url}";
            }
        }

        if ($masalah !== []) {
            foreach (array_unique($masalah) as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $this->info('Aset sesuai rilis: '.count($diperiksa).' berkas diperiksa.');

        return self::SUCCESS;
    }

    /**
     * Berkas per direktori build, misalnya ['build' => ['assets/app-x.js' => true], ...].
     *
     * @return array<string, array<string, bool>>
     */
    protected function manifests(): array
    {
        $hasil = [];

        foreach (self::DIREKTORI_BUILD as $direktori) {
            $path = public_path($direktori.'/manifest.json');

            if (! is_file($path)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($path), true);

            if (! is_array($manifest)) {
                continue;
            }

            $berkas = [];

            foreach ($manifest as $entri) {
                foreach (array_merge([$entri['file'] ?? null], $entri['css'] ?? [], $entri['assets'] ?? []) as $file) {
                    if (is_string($file) && $file !== '') {
                        $berkas[$file] = true;
                    }
                }
            }

            $hasil[$direktori] = $berkas;
        }

        return $hasil;
    }

    /**
     * URL aset build di HTML beserta direktori build dan nama berkasnya.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    protected function assetUrls(string $html, string $base): array
    {
        preg_match_all('/(?:src|href)\s*=\s*["\']([^"\']+)["\']/i', $html, $cocok);

        $hasil = [];

        foreach ($cocok[1] as $url) {
            $path = parse_url(html_entity_decode($url), PHP_URL_PATH);

            if (! is_string($path) || preg_match('#/(build|build-web)/(assets/[^/]+)$#', $path, $bagian) !== 1) {
                continue;
            }

            $hasil[$this->absolute($url, $base)] = [$bagian[1], $bagian[2]];
        }

        return $hasil;
    }

    protected function absolute(string $url, string $base): string
    {
        $url = html_entity_decode($url);

        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        $scheme = parse_url($base, PHP_URL_SCHEME);
        $host = parse_url($base, PHP_URL_HOST);
        $port = parse_url($base, PHP_URL_PORT);
        $origin = "{$scheme}://{$host}".($port ? ":{$port}" : '');

        if (str_starts_with($url, '//')) {
            return "{$scheme}:{$url}";
        }

        return str_starts_with($url, '/') ? $origin.$url : "{$base}/{$url}";
    }

    protected function request(string $method, string $url, bool $ikutiPengalihan = true): ?Response
    {
        try {
            $client = Http::timeout(15);

            if (! $ikutiPengalihan) {
                $client = $client->withoutRedirecting();
            }

            return $client->{$method}($url);
        } catch (Throwable) {
            return null;
        }
    }
}
