<?php

namespace App\Http\Controllers;

use App\Services\ApiProxyService;
use App\Services\SkorKualitasService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Skor Kualitas Data per Desa (Siklus SDI tahap Pemeriksaan,
 * Pasal 13 UU No. 28 Tahun 2026). OpenSID/OpenKab#337.
 */
class SkorKualitasController extends Controller
{
    public function __construct(
        private readonly ApiProxyService $apiProxyService,
        private readonly SkorKualitasService $skorKualitas,
    ) {}

    public function index(Request $request)
    {
        $baris = $this->dataSkor($request);

        $status = trim((string) $request->query('status', ''));

        if ($status !== '') {
            $baris = $baris->filter(static fn (array $item): bool => $item['status'] === $status)->values();
        }

        return view('laporan.skor_kualitas.index', [
            'title' => 'Skor Kualitas Data',
            'baris' => $baris,
            'status' => SkorKualitasService::STATUS_BAIK,
            'daftar_status' => [SkorKualitasService::STATUS_BAIK, SkorKualitasService::STATUS_CUKUP, SkorKualitasService::STATUS_KURANG],
            'status_terpilih' => $status,
            'ringkasan' => [
                'total_desa' => $baris->count(),
                'baik' => $baris->where('status', SkorKualitasService::STATUS_BAIK)->count(),
                'cukup' => $baris->where('status', SkorKualitasService::STATUS_CUKUP)->count(),
                'kurang' => $baris->where('status', SkorKualitasService::STATUS_KURANG)->count(),
            ],
        ]);
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        $baris = $this->dataSkor($request);
        $status = trim((string) $request->query('status', ''));

        if ($status !== '') {
            $baris = $baris->filter(static fn (array $item): bool => $item['status'] === $status)->values();
        }

        return response()->streamDownload(function () use ($baris): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Desa', 'Nama Desa', 'Kecamatan', 'Skor', 'Status', 'Sinkronisasi', 'Login Terakhir', 'Komponen Diperoleh']);

            foreach ($baris as $item) {
                fputcsv($out, [
                    $item['kode_desa'],
                    $item['nama_desa'],
                    $item['nama_kecamatan'],
                    $item['skor'],
                    $item['status'],
                    $item['perubahan_terakhir'],
                    $item['login_terakhir'],
                    json_encode($item['komponen']),
                ]);
            }

            fclose($out);
        }, 'skor-kualitas-data.csv', ['Content-Type' => 'text/csv']);
    }

    private function dataSkor(Request $request): \Illuminate\Support\Collection
    {
        $params = [
            'filter[kode_kabupaten]' => session('kabupaten.kode_kabupaten') ?? config('app.kodeKabupatenApi'),
            'page[size]' => 10000,
            'page[number]' => 1,
        ];

        if (session('kecamatan.kode_kecamatan')) {
            $params['filter[kode_kecamatan]'] = session('kecamatan.kode_kecamatan');
        }

        if ($request->filled('search')) {
            $params['filter[search]'] = $request->query('search');
        }

        $response = $this->apiProxyService->get('desa-aktif', $params);
        $now = Carbon::now();

        return collect($response['data'] ?? [])
            ->map(function (array $item) use ($now): array {
                $attributes = $item['attributes'] ?? [];
                $hasil = $this->skorKualitas->skor($attributes, $now);

                return [
                    'kode_desa' => $attributes['kode_desa'] ?? ($item['id'] ?? '-'),
                    'nama_desa' => $attributes['nama_desa'] ?? '-',
                    'nama_kecamatan' => $attributes['nama_kecamatan'] ?? '-',
                    'skor' => $hasil['skor'],
                    'status' => $hasil['status'],
                    'komponen' => $hasil['komponen'],
                    'perubahan_terakhir' => $attributes['perubahan_terakhir'] ?? '-',
                    'login_terakhir' => $attributes['login_terakhir'] ?? '-',
                ];
            })
            ->sortBy('skor')
            ->values();
    }
}
