<?php

namespace Tests\Feature;

use App\Models\Identitas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IdentitasLogoTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Logo default (fallback) harus dikirim sebagai body file, bukan jumlah byte,
     * dan tanpa error "headers already sent".
     */
    public function test_logo_default_dikirim_sebagai_berkas_gambar(): void
    {
        $fallback = public_path('assets/img/opensid_logo.png');

        // Pastikan tidak ada logo tersimpan (perubahan di-rollback oleh DatabaseTransactions).
        Identitas::query()->update(['logo' => null]);

        $response = $this->get('/pengaturan/logo');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame(File::get($fallback), $this->isiResponse($response));
    }

    /**
     * Logo yang tersimpan di storage harus dikirim sebagai body file.
     */
    public function test_logo_tersimpan_dikirim_sebagai_berkas_gambar(): void
    {
        $identitas = Identitas::first();
        if (! $identitas) {
            $this->markTestSkipped('Tidak ada data identitas.');
        }

        $namaFile = 'test-logo-'.uniqid().'.png';
        $pathDir = storage_path('app/public/img');
        $pathBerkas = $pathDir.'/'.$namaFile;
        File::ensureDirectoryExists($pathDir);
        File::put($pathBerkas, 'isi-logo-uji');

        try {
            $identitas->logo = $namaFile;
            $identitas->save();

            $response = $this->get('/pengaturan/logo');

            $response->assertOk();
            $response->assertHeader('Content-Type', 'image/png');
            $this->assertSame('isi-logo-uji', $this->isiResponse($response));
        } finally {
            File::delete($pathBerkas);
        }
    }

    /**
     * Ambil isi body response berkas (BinaryFileResponse men-stream file, bukan getContent()).
     */
    private function isiResponse($response): string
    {
        ob_start();
        $response->sendContent();

        return ob_get_clean();
    }
}
