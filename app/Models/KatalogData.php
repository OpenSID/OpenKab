<?php

namespace App\Models;

class KatalogData extends OpenKabModel
{
    /** {@inheritdoc} */
    protected $table = 'das_katalog_data';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama_dataset',
        'deskripsi',
        'produsen',
        'satuan',
        'frekuensi',
        'klasifikasi',
        'tahun_mulai',
        'url_api',
        'tags',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'tahun_mulai' => 'integer',
    ];
}
