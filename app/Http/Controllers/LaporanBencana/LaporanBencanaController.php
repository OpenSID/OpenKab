<?php

declare(strict_types=1);

namespace App\Http\Controllers\LaporanBencana;

use App\Enums\LaporanBencanaReason;
use App\Http\Controllers\Controller;
use App\Models\Identitas;
use App\Services\LaporanBencanaApiService;
use App\Services\LaporanBencanaResult;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman daftar + detail Laporan Bencana (FR-002/FR-003/FR-004).
 *
 * Fitur ini read-only (FR-009) — tidak ada method tulis di controller ini.
 * Kontrol akses ditegakkan lewat middleware `permission:laporan-bencana-read`
 * pada route (FR-008), bukan di dalam controller.
 */
class LaporanBencanaController extends Controller
{
    private const PER_HALAMAN = 20;

    public function __construct(protected LaporanBencanaApiService $laporanBencana) {}

    /**
     * Daftar laporan berstatus `diverifikasi` (FR-002/FR-011), difilter
     * `kabupaten_id` instance OpenKab yang aktif (FR-013).
     */
    public function index(Request $request): View
    {
        $halaman = max(1, (int) $request->query('halaman', 1));
        $kabupatenId = $this->kabupatenAktif();

        // FR-013: tanpa kabupaten_id yang diketahui, OpenKab MUST TIDAK pernah
        // memanggil API tanpa filter wilayah (risiko kebocoran data lintas
        // kabupaten pada deployment OpenDesa SiapPakai) — diperlakukan sebagai
        // `unavailable`, bukan permintaan tak terfilter.
        $result = $kabupatenId === null
            ? $this->unavailableKarenaKabupatenTidakDiketahui()
            : $this->laporanBencana->daftar([
                'kabupaten_id' => $kabupatenId,
                'halaman' => $halaman,
                'per_halaman' => self::PER_HALAMAN,
            ]);

        return view('laporan-bencana.index', [
            'title' => 'Laporan Bencana',
            'result' => $result,
            'halaman' => $halaman,
            'perHalaman' => self::PER_HALAMAN,
        ]);
    }

    /**
     * Detail satu laporan (FR-004). HTTP 404 (kontrak §2) diperlakukan
     * sebagai "tidak ditemukan" biasa — bukan `unavailable` (FR-010).
     */
    public function show(string $id): View
    {
        // Berbeda dari index()/daftar(): kontrak §2 tidak menyertakan
        // `kabupaten_id` pada endpoint detail — isolasi kabupaten untuk
        // permintaan ini ditegakkan di sisi API lewat token, bukan parameter
        // query (404 dikembalikan untuk laporan di luar kabupaten token
        // tersebut). Tidak ada guard `kabupatenAktif()` yang diperlukan di sini.
        $result = $this->laporanBencana->detail($id);

        if ($result->isEmpty()) {
            abort(404, 'Laporan tidak ditemukan.');
        }

        return view('laporan-bencana.show', [
            'title' => 'Detail Laporan Bencana',
            'result' => $result,
            'laporan' => $result->first(),
        ]);
    }

    /**
     * `kabupaten_id` instance OpenKab yang aktif (FR-013) — identitas lokal
     * instance ini, bukan yang dipilih pengguna (pola sama
     * `Controller::$identitas`/`kode_kab`).
     */
    protected function kabupatenAktif(): ?string
    {
        return Identitas::first()?->kode_kabupaten;
    }

    protected function unavailableKarenaKabupatenTidakDiketahui(): LaporanBencanaResult
    {
        return LaporanBencanaResult::unavailable(LaporanBencanaReason::fromValue(LaporanBencanaReason::NotConfigured));
    }
}
