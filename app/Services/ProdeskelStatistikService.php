<?php

namespace App\Services;

use App\Enums\DDKEnum;
use App\Enums\DDKPilihanProduksiTahunIniEnum;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Agregasi statistik komoditas Prodeskel untuk dasbor kabupaten (issue #882).
 *
 * Sumber data adalah tabel `prodeskel_ddk_produksi` di API database gabungan
 * (kategori k1_6a - k1_6g: tanaman pangan, buah-buahan, tanaman obat, tanaman
 * perkebunan, hasil hutan, pengolahan hasil ternak, dan perikanan).
 *
 * Endpoint produksi belum tentu tersedia pada setiap instance API. Karena itu
 * pemanggilan dibuat toleran terhadap kegagalan: bila API tidak dapat diakses
 * atau mengembalikan respons gagal, hasil ditandai `tersedia = false` dan
 * halaman menampilkan pesan kosong, bukan error.
 */
class ProdeskelStatistikService extends BaseApiService
{
    /**
     * Statistik produksi komoditas yang siap ditampilkan.
     *
     * @return array{
     *     tersedia: bool,
     *     ada_data: bool,
     *     pesan: string|null,
     *     ringkasan: array<string, int|float>,
     *     kategori: array<int, array<string, mixed>>
     * }
     */
    public function statistikProduksi(): array
    {
        $endpoint = (string) config('prodeskel.endpoints.produksi', '/api/v1/prodeskel/ddk/produksi');
        $filters = $this->filterWilayah();

        $cacheKey = $this->buildCacheKey('prodeskel-statistik-produksi', array_merge($filters, [
            'endpoint' => $endpoint,
        ]));

        return Cache::remember(
            $cacheKey,
            max(0, (int) config('prodeskel.cache_ttl', 3600)),
            fn (): array => $this->susunStatistik($endpoint, $filters)
        );
    }

    /**
     * Filter wilayah mengikuti halaman Prodeskel DDK Pangan yang sudah ada.
     *
     * @return array<string, mixed>
     */
    private function filterWilayah(): array
    {
        $filters = [];

        if (session()->has('kecamatan.kode_kecamatan')) {
            $filters['kode_kecamatan'] = session('kecamatan.kode_kecamatan');
        }

        if (session()->has('desa.id')) {
            $filters['config_desa'] = session('desa.id');
        }

        return $filters;
    }

    /**
     * Ambil seluruh baris produksi dari endpoint (dengan paginasi), lalu agregasi.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function susunStatistik(string $endpoint, array $filters): array
    {
        try {
            $records = $this->ambilData($endpoint, $filters);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil statistik produksi Prodeskel: '.$e->getMessage(), [
                'endpoint' => $endpoint,
            ]);

            return $this->hasilKosong(
                false,
                'Data statistik komoditas Prodeskel belum dapat ditampilkan karena API database gabungan belum menyediakan data produksi.'
            );
        }

        $katalog = $this->katalogKomoditas();
        $komoditas = [];
        $komoditasKeluarga = [];
        $kategoriKeluarga = [];
        $semuaKeluarga = [];

        foreach ($records as $record) {
            $attributes = $record['attributes'] ?? $record;

            if (! is_array($attributes)) {
                continue;
            }

            $kode = trim((string) ($attributes['kode_komoditas'] ?? ''));

            if ($kode === '') {
                continue;
            }

            $kodeKategori = $this->kategoriDariKode($kode);

            if (! isset($komoditas[$kode])) {
                $komoditas[$kode] = [
                    'kode' => $kode,
                    'komoditas' => $katalog[$kode]['komoditas'] ?? ($attributes['komoditas'] ?? $kode),
                    'satuan' => $katalog[$kode]['satuan'] ?? ($attributes['satuan'] ?? ''),
                    'kategori_kode' => $katalog[$kode]['kategori_kode'] ?? $kodeKategori,
                    'luas_panen' => 0.0,
                    'jumlah_pohon' => 0,
                    'nilai_produksi' => 0.0,
                ];
                $komoditasKeluarga[$kode] = [];
            }

            $komoditas[$kode]['luas_panen'] += (float) ($attributes['luas_panen'] ?? 0);
            $komoditas[$kode]['jumlah_pohon'] += (int) ($attributes['jumlah_pohon'] ?? 0);
            $komoditas[$kode]['nilai_produksi'] += (float) ($attributes['nilai_produksi_per_satuan'] ?? 0);

            $keluargaId = $attributes['prodeskel_ddk_id']
                ?? $attributes['keluarga_id']
                ?? $attributes['config_id']
                ?? null;

            if ($keluargaId !== null && $keluargaId !== '') {
                $keluargaId = (string) $keluargaId;
                $komoditasKeluarga[$kode][$keluargaId] = true;
                $kategoriKeluarga[$kodeKategori][$keluargaId] = true;
                $semuaKeluarga[$keluargaId] = true;
            }
        }

        if ($komoditas === []) {
            return $this->hasilKosong(
                true,
                'Belum ada data komoditas produksi Prodeskel yang tercatat pada wilayah ini.'
            );
        }

        $kategori = [];

        foreach ($komoditas as $kode => $row) {
            $kodeKategori = $row['kategori_kode'];
            unset($row['kategori_kode']);

            $row['jumlah_keluarga'] = count($komoditasKeluarga[$kode] ?? []);

            if (! isset($kategori[$kodeKategori])) {
                $kategori[$kodeKategori] = [
                    'kode' => $kodeKategori,
                    'nama' => DDKEnum::KODE_KATEGORI_PRODUKSI_TAHUN_INI[$kodeKategori] ?? 'Lainnya',
                    'items' => [],
                    'jumlah_keluarga' => 0,
                    'luas_panen' => 0.0,
                    'jumlah_pohon' => 0,
                    'nilai_produksi' => 0.0,
                ];
            }

            $kategori[$kodeKategori]['items'][] = $row;
            $kategori[$kodeKategori]['luas_panen'] += $row['luas_panen'];
            $kategori[$kodeKategori]['jumlah_pohon'] += $row['jumlah_pohon'];
            $kategori[$kodeKategori]['nilai_produksi'] += $row['nilai_produksi'];
        }

        foreach ($kategori as $kodeKategori => &$group) {
            $group['jumlah_keluarga'] = count($kategoriKeluarga[$kodeKategori] ?? []);
            $group['luas_panen'] = round($group['luas_panen'], 2);
            $group['nilai_produksi'] = round($group['nilai_produksi'], 2);

            usort($group['items'], static function (array $a, array $b): int {
                return ($b['luas_panen'] <=> $a['luas_panen'])
                    ?: strcmp((string) $a['komoditas'], (string) $b['komoditas']);
            });
        }
        unset($group);

        uksort($kategori, function (string $a, string $b): int {
            return $this->urutanKategori($a) <=> $this->urutanKategori($b);
        });

        $ringkasan = [
            'total_keluarga' => count($semuaKeluarga),
            'total_komoditas' => count($komoditas),
            'total_kategori' => count($kategori),
            'total_luas_panen' => round(array_sum(array_column($komoditas, 'luas_panen')), 2),
            'total_jumlah_pohon' => array_sum(array_column($komoditas, 'jumlah_pohon')),
            'total_nilai_produksi' => round(array_sum(array_column($komoditas, 'nilai_produksi')), 2),
        ];

        return [
            'tersedia' => true,
            'ada_data' => true,
            'pesan' => null,
            'ringkasan' => $ringkasan,
            'kategori' => array_values($kategori),
        ];
    }

    /**
     * Ambil baris produksi dari API dengan paginasi terbatas.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function ambilData(string $endpoint, array $filters): array
    {
        $url = rtrim((string) $this->baseUrl, '/').'/'.ltrim($endpoint, '/');
        $pageSize = max(1, (int) config('prodeskel.page_size', 100));
        $maxPages = max(1, (int) config('prodeskel.max_pages', 50));
        $timeout = max(1, (int) config('prodeskel.timeout', 20));

        $records = [];
        $page = 1;
        $lastPage = 1;

        do {
            $response = Http::withHeaders(array_merge($this->header, ['Accept' => 'application/json']))
                ->timeout($timeout)
                ->get($url, array_merge($filters, [
                    'page[size]' => $pageSize,
                    'page[number]' => $page,
                ]));

            if ($response->failed()) {
                throw new \RuntimeException('API mengembalikan status '.$response->status().'.');
            }

            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];

            // Dukungan respons JSON:API satu resource.
            if (is_array($data) && isset($data['attributes'])) {
                $data = [$data];
            }

            if (is_array($data)) {
                foreach ($data as $row) {
                    if (is_array($row)) {
                        $records[] = $row;
                    }
                }
            }

            $lastPage = $this->halamanTerakhir($json, $pageSize, is_array($data) ? count($data) : 0, $page);
            $page++;
        } while ($page <= $lastPage && $page <= $maxPages);

        return $records;
    }

    /**
     * Tentukan nomor halaman terakhir dari meta paginasi (mendukung beberapa bentuk).
     *
     * @param  array<string, mixed>  $json
     */
    private function halamanTerakhir(array $json, int $pageSize, int $jumlahBaris, int $halamanSekarang): int
    {
        $meta = $json['meta'] ?? [];
        $pagination = is_array($meta) ? ($meta['pagination'] ?? $meta) : [];

        foreach (['last', 'last_page', 'total_pages'] as $key) {
            if (isset($pagination[$key]) && is_numeric($pagination[$key])) {
                return max($halamanSekarang, (int) $pagination[$key]);
            }
        }

        if (isset($pagination['total']) && is_numeric($pagination['total'])) {
            return max($halamanSekarang, (int) ceil(((int) $pagination['total']) / $pageSize));
        }

        // Tanpa meta: lanjutkan hanya bila halaman penuh, tetap dibatasi max_pages.
        return $jumlahBaris >= $pageSize ? $halamanSekarang + 1 : $halamanSekarang;
    }

    /**
     * Katalog komoditas + satuan dari enum Prodeskel, diindeks per kode.
     *
     * @return array<string, array{komoditas: string, satuan: string, kategori_kode: string}>
     */
    private function katalogKomoditas(): array
    {
        $katalog = [];

        foreach (DDKPilihanProduksiTahunIniEnum::dataWithKode() as $namaKategori => $items) {
            $kodeKategori = array_search($namaKategori, DDKEnum::KODE_KATEGORI_PRODUKSI_TAHUN_INI, true);

            foreach ($items as $item) {
                $katalog[$item['kode']] = [
                    'komoditas' => $item['komoditas'],
                    'satuan' => $item['satuan'],
                    'kategori_kode' => $kodeKategori === false ? 'lainnya' : $kodeKategori,
                ];
            }
        }

        return $katalog;
    }

    /**
     * Turunkan kode kategori (mis. k1_6a) dari kode komoditas (mis. k1_6a_4).
     */
    private function kategoriDariKode(string $kode): string
    {
        foreach (array_keys(DDKEnum::KODE_KATEGORI_PRODUKSI_TAHUN_INI) as $kodeKategori) {
            if ($kode === $kodeKategori || str_starts_with($kode, $kodeKategori.'_')) {
                return $kodeKategori;
            }
        }

        return 'lainnya';
    }

    /**
     * Urutan kategori sesuai katalog Prodeskel; kategori tak dikenal di akhir.
     */
    private function urutanKategori(string $kodeKategori): int
    {
        $urutan = array_search($kodeKategori, array_keys(DDKEnum::KODE_KATEGORI_PRODUKSI_TAHUN_INI), true);

        return $urutan === false ? PHP_INT_MAX : $urutan;
    }

    /**
     * @return array{
     *     tersedia: bool,
     *     ada_data: bool,
     *     pesan: string|null,
     *     ringkasan: array<string, int|float>,
     *     kategori: array<int, array<string, mixed>>
     * }
     */
    private function hasilKosong(bool $tersedia, string $pesan): array
    {
        return [
            'tersedia' => $tersedia,
            'ada_data' => false,
            'pesan' => $pesan,
            'ringkasan' => [
                'total_keluarga' => 0,
                'total_komoditas' => 0,
                'total_kategori' => 0,
                'total_luas_panen' => 0,
                'total_jumlah_pohon' => 0,
                'total_nilai_produksi' => 0,
            ],
            'kategori' => [],
        ];
    }
}
