<?php

namespace App\Http\Controllers;

use App\Services\ImageProxyAllowlistService;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImageProxyController extends Controller
{
    private const MAX_CACHE_BYTES = 1048576; // 1MB default, configurable

    private const MAX_REDIRECTS = 3;

    private const REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    public function __construct(private readonly ImageProxyAllowlistService $allowlist) {}

    public function proxy(Request $request): Response
    {
        $url = $request->get('url');

        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            Log::warning('ImageProxyController: Invalid URL provided', ['url' => $url]);
            abort(400, 'Invalid URL');
        }

        $parsed = parse_url($url);
        $host = $parsed['host'] ?? null;

        if (! $host) {
            Log::warning('ImageProxyController: Invalid host', ['url' => $url]);
            abort(400, 'Invalid host');
        }

        if (! $this->allowlist->isAllowed($host)) {
            Log::warning('ImageProxyController: Host not in allowlist', ['host' => $host]);
            abort(403, 'Host not allowed');
        }

        $cacheKey = 'image_proxy_'.md5($url);
        $cacheTtl = config('image_proxy.cache_ttl', 3600);

        $cachedImage = Cache::get($cacheKey);
        if ($cachedImage) {
            Log::debug('ImageProxyController: Serving cached image', ['url' => $url]);

            return $this->imageResponse($cachedImage['content'], $cachedImage['content_type'], $cacheTtl);
        }

        $timeout = config('image_proxy.default_timeout', 10);
        try {
            $response = $this->fetch($url, $timeout);
        } catch (\Exception $e) {
            Log::warning('ImageProxyController: External image request failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            abort(404, 'Image not found');
        }

        if ($response === null) {
            Log::warning('ImageProxyController: Redirect target not in allowlist or too many redirects', ['url' => $url]);
            abort(403, 'Redirect target not allowed');
        }

        if (! $response->successful()) {
            Log::warning('ImageProxyController: External image request failed', [
                'url' => $url,
                'status' => $response->status(),
            ]);
            abort(404, 'Image not found');
        }

        $content = $response->body();
        $contentType = $response->header('Content-Type') ?? '';

        if (! str_starts_with($contentType, 'image/')) {
            Log::warning('ImageProxyController: URL does not point to an image', [
                'url' => $url,
                'content_type' => $contentType,
            ]);
            abort(400, 'URL does not point to an image');
        }

        $maxCacheBytes = config('image_proxy.max_cache_bytes', self::MAX_CACHE_BYTES);
        $bytes = strlen($content);

        if ($bytes <= $maxCacheBytes) {
            Cache::put($cacheKey, ['content' => $content, 'content_type' => $contentType], $cacheTtl);
            Log::debug('ImageProxyController: Image cached and served', ['url' => $url, 'content_type' => $contentType, 'bytes' => $bytes]);
        } else {
            Log::warning('ImageProxyController: Skipping cache, payload too large', ['url' => $url, 'bytes' => $bytes, 'max' => $maxCacheBytes]);
        }

        return $this->imageResponse($content, $contentType, $cacheTtl);
    }

    /**
     * Ambil gambar tanpa redirect otomatis. Setiap tujuan redirect diperiksa ulang terhadap allowlist.
     * Mengembalikan null jika tujuan redirect tidak diizinkan atau melebihi batas hop.
     */
    private function fetch(string $url, int $timeout): ?HttpResponse
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $response = Http::timeout($timeout)->withoutRedirecting()->get($url);

            if (! in_array($response->status(), self::REDIRECT_STATUSES, true)) {
                return $response;
            }

            $next = $this->resolveRedirect($url, (string) $response->header('Location'));

            if ($next === null || ! $this->allowlist->isAllowed((string) parse_url($next, PHP_URL_HOST))) {
                return null;
            }

            $url = $next;
        }

        return null;
    }

    /**
     * Resolve Location: URL absolut, protocol-relative, atau path absolut. Path relatif tanpa "/" ditolak.
     */
    private function resolveRedirect(string $base, string $location): ?string
    {
        if ($location === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $scheme.'://'.$host.$port.$location;
        }

        return null;
    }

    private function imageResponse(string $content, string $contentType, int $ttl): Response
    {
        return response($content)
            ->header('Content-Type', $contentType)
            ->header('Cache-Control', 'public, max-age='.$ttl);
    }
}
