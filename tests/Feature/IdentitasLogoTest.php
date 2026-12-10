<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class IdentitasLogoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ambil_berkas_tampil_mengembalikan_binary_file_response(): void
    {
        $response = ambilBerkas(public_path('assets/img/opensid_logo.png'));

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        // Symfony menyusun ulang direksi Cache-Control saat prepare(), jadi
        // periksa per token, bukan string utuh.
        foreach (['no-store', 'no-transform', 'must-revalidate'] as $directive) {
            $this->assertStringContainsString(
                $directive,
                $response->headers->get('Cache-Control') ?? ''
            );
        }
        // Content-Type header baru diset Symfony saat prepare() oleh kernel,
        // jadi di level helper periksa mime type berkasnya langsung.
        $this->assertSame('image/png', $response->getFile()->getMimeType());
    }

    public function test_ambil_berkas_download_mengembalikan_response_unduhan(): void
    {
        $response = ambilBerkas(public_path('assets/img/opensid_logo.png'), false);

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('Content-Disposition') ?? ''
        );
    }

    public function test_ambil_berkas_tidak_ada_fallback_ke_logo_default(): void
    {
        $response = ambilBerkas(public_path('assets/img/berkas-tidak-ada-1331.png'));

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(
            realpath(public_path('assets/img/opensid_logo.png')),
            realpath($response->getFile()->getPathname())
        );
    }

    public function test_endpoint_logo_mengembalikan_file_tanpa_error_headers_already_sent(): void
    {
        $this->get('/pengaturan/logo')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }
}
