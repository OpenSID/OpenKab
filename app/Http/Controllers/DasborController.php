<?php

namespace App\Http\Controllers;

use App\Models\Identitas;
use App\Services\ApiProxyService;
use App\Services\SkorKualitasService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DasborController extends Controller
{
    public function index()
    {
        $identitas = new Identitas();
        $data = $identitas->pengaturan();
        $totalDesa = 0;
        $pendudukSummary = 0;
        $configSummary = 0;
        $keluargaSummary = 0;
        $categoriesItems = [
            ['key' => 'kecamatan', 'url' => url('kecamatan'), 'text' => 'kecamatan', 'value' => $configSummary, 'icon' => 'web/img/kecamatan.jpg'],
            ['key' => 'desa', 'url' => url('desa'), 'text' => strtolower($data['sebutanDesa'] ?? 'desa'), 'value' => $totalDesa, 'icon' => 'web/img/kelurahan.jpg'],
            ['key' => 'penduduk', 'url' => url('penduduk'), 'text' => 'jumlah penduduk', 'value' => $pendudukSummary, 'icon' => 'web/img/penduduk.jpg'],
            ['key' => 'keluarga', 'url' => url('keluarga'), 'text' => 'jumlah keluarga', 'value' => $keluargaSummary, 'icon' => 'web/img/bantuan.jpg'],
        ];

        $peringatan = $this->peringatanDesa();

        return view('dasbor.index', compact('data', 'categoriesItems', 'peringatan'));
    }

    /**
     * Desa yang perlu perhatian: skor kualitas Kurang atau sinkronisasi
     * terakhir lebih dari 30 hari (Siklus SDI tahap Pemeriksaan, #337).
     * Kosong bila API database gabungan tidak terjangkau.
     */
    private function peringatanDesa(): Collection
    {
        try {
            $params = [
                'filter[kode_kabupaten]' => session('kabupaten.kode_kabupaten') ?? config('app.kodeKabupatenApi'),
                'page[size]' => 10000,
                'page[number]' => 1,
            ];

            if (session('kecamatan.kode_kecamatan')) {
                $params['filter[kode_kecamatan]'] = session('kecamatan.kode_kecamatan');
            }

            $response = app(ApiProxyService::class)->get('desa-aktif', $params);
            $skorKualitas = app(SkorKualitasService::class);
            $now = Carbon::now();

            return collect($response['data'] ?? [])
                ->map(static function (array $item) use ($skorKualitas, $now): array {
                    $attributes = $item['attributes'] ?? [];
                    $hasil = $skorKualitas->skor($attributes, $now);
                    $perubahan = $attributes['perubahan_terakhir'] ?? null;
                    $sinkronLama = true;
                    if (is_string($perubahan) && trim($perubahan) !== '' && ! str_starts_with($perubahan, '0000-00-00')) {
                        try {
                            $sinkronLama = Carbon::parse($perubahan)->addDays(30)->lt($now);
                        } catch (\Exception) {
                            $sinkronLama = true;
                        }
                    }

                    return [
                        'nama_desa' => $attributes['nama_desa'] ?? '-',
                        'nama_kecamatan' => $attributes['nama_kecamatan'] ?? '-',
                        'skor' => $hasil['skor'],
                        'status' => $hasil['status'],
                        'sinkron_lama' => $sinkronLama,
                        'perubahan_terakhir' => $perubahan ?: '-',
                    ];
                })
                ->filter(static fn (array $item): bool => $item['status'] === SkorKualitasService::STATUS_KURANG || $item['sinkron_lama'])
                ->sortBy('skor')
                ->take(5)
                ->values();
        } catch (\Throwable $e) {
            return collect();
        }
    }
}
