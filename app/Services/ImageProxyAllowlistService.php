<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class ImageProxyAllowlistService
{
    public const SETTING_KEY = 'image_proxy_allowed_hosts';

    private const CACHE_KEY = 'image_proxy_allowed_hosts';

    private const CACHE_TTL = 300;

    // Host harus punya minimal satu titik dan TLD huruf, sehingga alamat IP dan "localhost" ditolak.
    private const HOST_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+([a-z]{2,63}|xn--[a-z0-9-]{1,59})$/';

    /**
     * Daftar host yang diizinkan, dibaca dari tabel setting dan di-cache.
     *
     * @return string[]
     */
    public function hosts(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $hosts = json_decode((string) Setting::where('key', self::SETTING_KEY)->value('value'), true);

            return is_array($hosts) ? array_values(array_filter($hosts, 'is_string')) : [];
        });
    }

    /**
     * Host diterima jika sama persis atau subdomain dari salah satu host di daftar.
     */
    public function isAllowed(string $host): bool
    {
        $host = strtolower($host);

        foreach ($this->hosts() as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string[]  $hosts  Sudah dinormalisasi dan valid
     */
    public function save(array $hosts): void
    {
        Setting::updateOrCreate(['key' => self::SETTING_KEY], [
            'name' => 'Daftar Host Image Proxy',
            'value' => json_encode(array_values($hosts), JSON_UNESCAPED_SLASHES),
            'type' => 'image_proxy',
            'description' => 'Host sumber gambar yang boleh diambil lewat /image-proxy',
        ]);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Normalisasi masukan. Menerima URL penuh, host dengan port, atau host biasa.
     *
     * @param  array<int, mixed>  $inputs
     * @return array{hosts: string[], invalid: string[]}
     */
    public function parseHosts(array $inputs): array
    {
        $hosts = [];
        $invalid = [];

        foreach ($inputs as $input) {
            if (! is_string($input) || trim($input) === '') {
                continue;
            }

            $host = $this->normalizeHost($input);

            if ($host === null) {
                $invalid[] = trim($input);
            } else {
                $hosts[$host] = $host;
            }
        }

        $hosts = array_values($hosts);
        sort($hosts);

        return ['hosts' => $hosts, 'invalid' => $invalid];
    }

    /**
     * Ambil host dari kolom website dan logo setiap desa.
     *
     * @param  array<int, array>  $desaItems  Item `data` dari API desa-aktif
     * @return string[]
     */
    public function hostsFromDesa(array $desaItems): array
    {
        $urls = [];

        foreach ($desaItems as $item) {
            foreach (['website', 'logo'] as $field) {
                $url = $item['attributes'][$field] ?? null;

                if (is_string($url) && trim($url) !== '') {
                    $urls[] = $url;
                }
            }
        }

        return $this->parseHosts($urls)['hosts'];
    }

    /**
     * Gabungkan host yang sudah ada dengan host baru tanpa duplikat.
     *
     * @return string[]
     */
    public function mergeHosts(array $existing, array $generated): array
    {
        $merged = array_values(array_unique(array_merge($existing, $generated)));
        sort($merged);

        return $merged;
    }

    private function normalizeHost(string $input): ?string
    {
        $host = strtolower(trim($input));
        $host = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host);
        $host = preg_replace('#[/?\#].*$#', '', $host);
        $host = preg_replace('#:\d+$#', '', $host);
        $host = rtrim((string) $host, '.');

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return preg_match(self::HOST_PATTERN, $host) ? $host : null;
    }
}
