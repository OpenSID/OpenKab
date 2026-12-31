<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Service Klien API Database Gabungan (Laporan Bencana)
    |--------------------------------------------------------------------------
    |
    | OpenKab tidak memiliki tabel untuk data laporan bencana itu sendiri
    | (Constitution III / FR-001). Seluruh baca melewati API database gabungan
    | lewat service `App\Services\LaporanBencanaApiService`.
    |
    | Base URL dan token TIDAK dikonfigurasi di sini: keduanya mengikuti
    | pengaturan database gabungan yang sudah ada (sama persis dengan yang
    | dipakai DataSpasialApiService — lihat research.md R1):
    |   - URL  : config('app.databaseGabunganUrl') / env API_DATABASE_GABUNGAN_HOST
    |   - token: Setting `database_gabungan_api_key`
    | Berkas ini hanya menyimpan setelan operasional.
    |
    */

    /*
    | Batas waktu permintaan dalam detik.
    */
    'timeout' => (int) env('API_LAPORAN_BENCANA_TIMEOUT', 10),

    /*
    | Masa berlaku cache operasi baca dalam detik. 0 berarti cache nonaktif.
    |
    | Laporan bencana bersifat time-sensitive (SC-001: status diverifikasi
    | WAJIB tampil dalam ≤5 menit) — TTL jauh lebih pendek dari DataSpasial.
    */
    'cache_ttl' => (int) env('API_LAPORAN_BENCANA_CACHE_TTL', 60),

    /*
    | Store cache yang dipakai. null berarti memakai default aplikasi.
    */
    'cache_store' => env('API_LAPORAN_BENCANA_CACHE_STORE'),

    /*
    | Prefix kunci cache operasi baca.
    */
    'cache_prefix' => 'laporanbencana:get:',

    /*
    | Prefix path endpoint Laporan Bencana di sisi API database gabungan
    | (lihat contracts/laporan-bencana-api.md).
    */
    'path_prefix' => '/api/v1/laporan-bencana',

    /*
    | Pesan yang ditampilkan ke pengguna saat data tidak dapat diperoleh
    | (FR-010). WAJIB generik — detail teknis hanya untuk log backend.
    */
    'unavailable_message' => 'Data sementara tidak tersedia. Silakan coba lagi nanti.',

];
