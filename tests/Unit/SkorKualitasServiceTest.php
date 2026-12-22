<?php

namespace Tests\Unit;

use App\Services\SkorKualitasService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class SkorKualitasServiceTest extends TestCase
{
    private SkorKualitasService $service;

    private Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SkorKualitasService();
        $this->now = Carbon::parse('2026-12-15 12:00:00');
    }

    public function test_desa_lengkap_dan_mutakhir_mendapat_skor_berstatus_baik(): void
    {
        $hasil = $this->service->skor([
            'perubahan_terakhir' => '2026-12-14 09:00:00',
            'login_terakhir' => '2026-12-15 08:00:00',
            'penduduk' => 1200,
            'artikel' => 34,
            'surat' => 210,
            'traffic' => 5600,
        ], $this->now);

        $this->assertSame(100, $hasil['skor']);
        $this->assertSame(SkorKualitasService::STATUS_BAIK, $hasil['status']);
    }

    public function test_desa_lama_tidak_sinkron_dan_kosong_mendapat_skor_rendah(): void
    {
        $hasil = $this->service->skor([
            'perubahan_terakhir' => '2026-01-01 09:00:00',
            'login_terakhir' => '2026-02-01 08:00:00',
            'penduduk' => 0,
            'artikel' => 0,
            'surat' => 0,
            'traffic' => 0,
        ], $this->now);

        $this->assertSame(0, $hasil['skor']);
        $this->assertSame(SkorKualitasService::STATUS_KURANG, $hasil['status']);
    }

    public function test_tanggal_nol_dianggap_belum_pernah(): void
    {
        $hasil = $this->service->skor([
            'perubahan_terakhir' => '0000-00-00 00:00:00',
            'login_terakhir' => '0000-00-00',
            'penduduk' => 500,
        ], $this->now);

        $this->assertSame(0, $hasil['komponen']['sinkronisasi']['nilai']);
        $this->assertSame(0, $hasil['komponen']['aktivitas']['nilai']);
        // Komponen yang tersedia saja yang dinormalisasi ke 100 (15 dari 70).
        $this->assertSame(21, $hasil['skor']);
    }

    public function test_komponen_hilang_tidak_menghukum_desa(): void
    {
        $hasil = $this->service->skor([
            'perubahan_terakhir' => '2026-12-14 09:00:00',
            'login_terakhir' => '2026-12-14 09:00:00',
        ], $this->now);

        $this->assertSame(100, $hasil['skor']);
        $this->assertFalse($hasil['komponen']['penduduk']['tersedia']);
    }
}
