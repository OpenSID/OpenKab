<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Skor kualitas data per desa (tahap Pemeriksaan Siklus SDI, Pasal 13
 * UU No. 28 Tahun 2026) dari atribut laporan desa aktif database gabungan:
 * kemutakhiran sinkronisasi, aktivitas pengelola, dan kelengkapan isi
 * (penduduk, artikel, surat, traffic). OpenSID/OpenKab#337.
 */
class SkorKualitasService
{
    public const STATUS_BAIK = 'Baik';

    public const STATUS_CUKUP = 'Cukup';

    public const STATUS_KURANG = 'Kurang';

    /**
     * @param  array<string, mixed>  $attributes  Atribut satu desa dari endpoint desa-aktif.
     * @return array{skor: int, status: string, komponen: array<string, array{nilai: int, maksimum: int, tersedia: bool}>}
     */
    public function skor(array $attributes, ?CarbonInterface $now = null): array
    {
        $now ??= Carbon::now();

        $komponen = [
            'sinkronisasi' => $this->skorTanggal($attributes['perubahan_terakhir'] ?? null, $now, [
                7 => 35, 30 => 25, 90 => 10,
            ], tersedia: array_key_exists('perubahan_terakhir', $attributes)),
            'aktivitas' => $this->skorTanggal($attributes['login_terakhir'] ?? null, $now, [
                7 => 20, 30 => 12, 90 => 5,
            ], tersedia: array_key_exists('login_terakhir', $attributes)),
            'penduduk' => $this->skorAdaIsi($attributes, 'penduduk', 15),
            'artikel' => $this->skorAdaIsi($attributes, 'artikel', 10),
            'surat' => $this->skorAdaIsi($attributes, 'surat', 10),
            'traffic' => $this->skorAdaIsi($attributes, 'traffic', 10),
        ];

        $totalTersedia = array_sum(array_column(array_filter($komponen, static fn (array $k): bool => $k['tersedia']), 'maksimum'));
        $totalNilai = array_sum(array_column($komponen, 'nilai'));

        $skor = $totalTersedia > 0 ? (int) round($totalNilai / $totalTersedia * 100) : 0;

        return [
            'skor' => $skor,
            'status' => $skor >= 80 ? self::STATUS_BAIK : ($skor >= 50 ? self::STATUS_CUKUP : self::STATUS_KURANG),
            'komponen' => $komponen,
        ];
    }

    /**
     * @param  array<int, int>  $ambangNilai  Jumlah hari => nilai (urut hari terkecil dulu).
     * @return array{nilai: int, maksimum: int, tersedia: bool}
     */
    private function skorTanggal(mixed $nilai, CarbonInterface $now, array $ambangNilai, bool $tersedia): array
    {
        $maksimum = max($ambangNilai);

        if (! $tersedia || ! is_string($nilai) || trim($nilai) === '' || str_starts_with($nilai, '0000-00-00')) {
            return ['nilai' => 0, 'maksimum' => $maksimum, 'tersedia' => $tersedia];
        }

        try {
            $tanggal = Carbon::parse($nilai);
        } catch (\Exception) {
            return ['nilai' => 0, 'maksimum' => $maksimum, 'tersedia' => $tersedia];
        }

        foreach ($ambangNilai as $batasHari => $poin) {
            if ($tanggal->copy()->addDays($batasHari)->gte($now)) {
                return ['nilai' => $poin, 'maksimum' => $maksimum, 'tersedia' => true];
            }
        }

        return ['nilai' => 0, 'maksimum' => $maksimum, 'tersedia' => true];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{nilai: int, maksimum: int, tersedia: bool}
     */
    private function skorAdaIsi(array $attributes, string $kunci, int $maksimum): array
    {
        if (! array_key_exists($kunci, $attributes)) {
            return ['nilai' => 0, 'maksimum' => $maksimum, 'tersedia' => false];
        }

        $nilai = (int) preg_replace('/[^0-9]/', '', (string) ($attributes[$kunci] ?? ''));

        return ['nilai' => $nilai > 0 ? $maksimum : 0, 'maksimum' => $maksimum, 'tersedia' => true];
    }
}
