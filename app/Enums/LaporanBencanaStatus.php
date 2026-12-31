<?php

declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * Status laporan bencana, sebagaimana DIBACA dari database gabungan.
 *
 * OpenKab tidak pernah mendefinisikan ulang atau menuliskan nilai ini —
 * transisi `baru` -> `diverifikasi` dimiliki OpenSID/KelolaDesa (FR-009/
 * FR-012). Hanya `Diverifikasi` yang pernah sampai ke UI OpenKab (FR-002,
 * difilter di level query API).
 *
 * @method static static Baru()
 * @method static static Diverifikasi()
 */
final class LaporanBencanaStatus extends Enum
{
    public const Baru = 'baru';

    public const Diverifikasi = 'diverifikasi';
}
