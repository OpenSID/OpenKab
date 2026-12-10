<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Endpoint API Database Gabungan
    |--------------------------------------------------------------------------
    |
    | Halaman "Statistik Prodeskel" mengagregasi data komoditas produksi
    | (kategori k1_6a - k1_6g) dari API database gabungan. Path endpoint
    | dibuat dapat dikonfigurasi karena belum semua instance API menyediakan
    | endpoint produksi. Bila endpoint tidak tersedia, halaman tetap tampil
    | dengan pesan kosong (tidak gagal).
    |
    */

    'endpoints' => [
        'produksi' => env('PRODESKEL_PRODUKSI_ENDPOINT', '/api/v1/prodeskel/ddk/produksi'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Pengambilan Data
    |--------------------------------------------------------------------------
    |
    | Data diambil per halaman dengan parameter page[size] dan page[number].
    | page_size membatasi jumlah baris per permintaan, sedangkan max_pages
    | mencegah pengambilan tak terbatas bila meta paginasi tidak lengkap.
    |
    */

    'page_size' => (int) env('PRODESKEL_PAGE_SIZE', 100),

    'max_pages' => (int) env('PRODESKEL_MAX_PAGES', 50),

    'timeout' => (int) env('PRODESKEL_TIMEOUT', 20),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Hasil agregasi disimpan sementara agar dasbor kabupaten tidak
    | memanggil API berulang kali pada setiap permintaan halaman.
    |
    */

    'cache_ttl' => (int) env('PRODESKEL_CACHE_TTL', 3600),

];
