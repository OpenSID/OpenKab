<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\LaporanBencanaReason;
use Exception;
use Throwable;

/**
 * Penanda internal bahwa data Laporan Bencana tidak dapat diperoleh
 * sementara (pola sama `DataSpasialUnavailableException`).
 *
 * Exception ini TIDAK PERNAH boleh lepas ke controller — pemanggil publik
 * selalu memperoleh `App\Services\LaporanBencanaResult` dengan status
 * `unavailable` (FR-010).
 */
class LaporanBencanaUnavailableException extends Exception
{
    public function __construct(
        public readonly LaporanBencanaReason $reason,
        public readonly string $endpoint = '',
        public readonly int $httpStatus = 0,
        ?string $message = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message ?? $reason->value,
            0,
            $previous
        );
    }

    /**
     * Pesan yang aman ditampilkan ke pengguna akhir (FR-010).
     */
    public function userMessage(): string
    {
        return LaporanBencanaReason::userMessage();
    }
}
