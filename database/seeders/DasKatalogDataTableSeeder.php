<?php

namespace Database\Seeders;

use App\Models\KatalogData;
use Illuminate\Database\Seeder;

class DasKatalogDataTableSeeder extends Seeder
{
    /**
     * Isi awal katalog metadata dataset (OpenSID/OpenKab#337).
     * Idempoten: updateOrCreate berdasarkan nama_dataset.
     */
    public function run(): void
    {
        $datasets = [
            [
                'nama_dataset' => 'Kependudukan (Penduduk dan Keluarga)',
                'deskripsi' => 'Data penduduk dan keluarga per desa hasil sinkronisasi OpenSID database gabungan.',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Jiwa / KK',
                'frekuensi' => 'Bulanan',
                'klasifikasi' => 'Terbatas',
                'url_api' => '/api/v1/penduduk',
                'tags' => 'kependudukan,kk',
            ],
            [
                'nama_dataset' => 'DTKS dan Bantuan Sosial',
                'deskripsi' => 'Data terpadu kesejahteraan sosial dan penerima program bantuan.',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Jiwa / KK',
                'frekuensi' => 'Bulanan',
                'klasifikasi' => 'Terbatas',
                'tags' => 'dtks,bantuan,sosial',
            ],
            [
                'nama_dataset' => 'Data Presisi',
                'deskripsi' => 'Indikator presisi 11 domain: adat, aktivitas keagamaan, jaminan sosial, kesehatan, ketenagakerjaan, pangan, papan, pendidikan, sandang, seni-budaya, dan laporan.',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Indikator',
                'frekuensi' => 'Tahunan',
                'klasifikasi' => 'Publik',
                'tags' => 'presisi,statistik',
            ],
            [
                'nama_dataset' => 'Statistik Prodeskel (DDK Produksi)',
                'deskripsi' => 'Produksi komoditas pertanian, perkebunan, hasil hutan, pengolahan hasil ternak, dan perikanan per keluarga (kategori k1_6a-k1_6g).',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Kg / Ha',
                'frekuensi' => 'Tahunan',
                'klasifikasi' => 'Publik',
                'url_api' => '/api/v1/prodeskel/ddk/produksi',
                'tags' => 'prodeskel,produksi,mbg',
            ],
            [
                'nama_dataset' => 'Data Spasial Desa',
                'deskripsi' => 'Objek dan sebaran spasial wilayah desa (batas, sarana, dan titik lokasi) untuk dasbor spasial kabupaten.',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Objek',
                'frekuensi' => 'Tahunan',
                'klasifikasi' => 'Publik',
                'tags' => 'spasial,gis',
            ],
            [
                'nama_dataset' => 'Suplemen',
                'deskripsi' => 'Data sasaran program/suplemen per desa beserta anggota sasarannya.',
                'produsen' => 'Pemerintah Desa via OpenSID',
                'satuan' => 'Sasaran',
                'frekuensi' => 'Bulanan',
                'klasifikasi' => 'Terbatas',
                'tags' => 'suplemen,program',
            ],
            [
                'nama_dataset' => 'Laporan Desa Aktif',
                'deskripsi' => 'Status keaktifan sinkronisasi desa berdasarkan login dan perubahan data terakhir.',
                'produsen' => 'OpenKab (database gabungan)',
                'satuan' => 'Desa',
                'frekuensi' => 'Harian',
                'klasifikasi' => 'Publik',
                'tags' => 'monitoring,sinkronisasi',
            ],
        ];

        foreach ($datasets as $dataset) {
            KatalogData::updateOrCreate(['nama_dataset' => $dataset['nama_dataset']], $dataset);
        }
    }
}
