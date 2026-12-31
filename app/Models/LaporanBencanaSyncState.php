<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cursor polling job `laporan-bencana:sync` per `kabupaten_id` (FR-005/R5).
 *
 * Murni state internal job — tidak pernah dibaca/ditulis oleh request user
 * biasa. `last_checked_at` null berarti belum pernah polling untuk kabupaten
 * tersebut (job pertama mengambil seluruh laporan `diverifikasi` tanpa batas
 * bawah waktu).
 */
class LaporanBencanaSyncState extends Model
{
    protected $fillable = [
        'kabupaten_id',
        'last_checked_at',
    ];

    protected $casts = [
        'last_checked_at' => 'datetime',
    ];
}
