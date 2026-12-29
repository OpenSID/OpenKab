<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * openkab:cek-aset (#1344): HTML login/beranda harus merujuk aset yang ada di
 * manifest rilis, dan semua aset di manifest harus dapat diunduh.
 */
class CekAsetCommandTest extends TestCase
{
    private const BASE = 'http://openkab.uji';

    private string $cssAdmin;

    private string $cssWeb;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $web = json_decode(file_get_contents(public_path('build-web/manifest.json')), true);

        $this->cssAdmin = $admin['resources/sass/app.scss']['file'];
        $this->cssWeb = $web['resources/sass/web.scss']['file'];
    }

    private function htmlDenganAset(string $href): string
    {
        return '<html><head><link rel="stylesheet" href="'.$href.'"></head><body></body></html>';
    }

    #[Test]
    public function lulus_bila_html_login_dan_beranda_merujuk_aset_terbaru(): void
    {
        Http::fake([
            self::BASE.'/login' => Http::response($this->htmlDenganAset(self::BASE."/build/{$this->cssAdmin}")),
            self::BASE.'/' => Http::response($this->htmlDenganAset("/build-web/{$this->cssWeb}")),
            self::BASE.'/*' => Http::response('', 200),
        ]);

        $this->artisan('openkab:cek-aset', ['--url' => self::BASE])
            ->expectsOutputToContain('Aset sesuai rilis')
            ->assertSuccessful();

        Http::assertSent(fn ($request) => $request->method() === 'HEAD'
            && $request->url() === self::BASE."/build/{$this->cssAdmin}");
        Http::assertSent(fn ($request) => $request->method() === 'HEAD'
            && $request->url() === self::BASE."/build-web/{$this->cssWeb}");
    }

    #[Test]
    public function lulus_dan_melewati_beranda_bila_situs_web_nonaktif(): void
    {
        Http::fake([
            self::BASE.'/login' => Http::response($this->htmlDenganAset("/build/{$this->cssAdmin}")),
            self::BASE.'/' => Http::response('', 302, ['Location' => self::BASE.'/login']),
            self::BASE.'/*' => Http::response('', 200),
        ]);

        $this->artisan('openkab:cek-aset', ['--url' => self::BASE])
            ->expectsOutputToContain('Beranda dialihkan')
            ->expectsOutputToContain('Aset sesuai rilis')
            ->assertSuccessful();
    }

    #[Test]
    public function gagal_bila_html_masih_merujuk_aset_lama(): void
    {
        Http::fake([
            self::BASE.'/login' => Http::response($this->htmlDenganAset('/build/assets/app-LAMA1234.css')),
            self::BASE.'/' => Http::response('', 302, ['Location' => self::BASE.'/login']),
            self::BASE.'/*' => Http::response('', 200),
        ]);

        $this->artisan('openkab:cek-aset', ['--url' => self::BASE])
            ->expectsOutputToContain('Aset basi')
            ->assertFailed();
    }

    #[Test]
    public function gagal_bila_ada_aset_manifest_yang_tidak_dapat_diunduh(): void
    {
        Http::fake([
            self::BASE.'/login' => Http::response($this->htmlDenganAset("/build/{$this->cssAdmin}")),
            self::BASE.'/' => Http::response('', 302, ['Location' => self::BASE.'/login']),
            self::BASE.'/build-web/*' => Http::response('', 404),
            self::BASE.'/*' => Http::response('', 200),
        ]);

        $this->artisan('openkab:cek-aset', ['--url' => self::BASE])
            ->expectsOutputToContain('Aset tidak dapat diunduh (404)')
            ->assertFailed();
    }

    #[Test]
    public function gagal_bila_halaman_login_tidak_dapat_dimuat(): void
    {
        Http::fake([
            self::BASE.'/login' => Http::response('error', 500),
            self::BASE.'/' => Http::response('', 302, ['Location' => self::BASE.'/login']),
            self::BASE.'/*' => Http::response('', 200),
        ]);

        $this->artisan('openkab:cek-aset', ['--url' => self::BASE])
            ->expectsOutputToContain('Halaman login tidak dapat dimuat (500)')
            ->assertFailed();
    }

    #[Test]
    public function menolak_url_yang_bukan_http_atau_https(): void
    {
        Http::fake();

        $this->artisan('openkab:cek-aset', ['--url' => 'file:///etc/passwd'])
            ->expectsOutputToContain('URL tidak valid')
            ->assertExitCode(2);

        Http::assertNothingSent();
    }
}
