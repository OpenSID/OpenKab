<?php

declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * Penyebab data Laporan Bencana tidak dapat diperoleh (pola sama
 * `DataSpasialReason`).
 *
 * CATATAN PENTING: enum ini hanya untuk keperluan diagnosa (log backend).
 * UI tidak pernah membedakan penyebab ini — selalu pesan generik yang sama
 * (FR-010).
 *
 * @method static static NotConfigured()
 * @method static static Timeout()
 * @method static static ConnectionFailed()
 * @method static static ServiceUnavailable()
 * @method static static ClientError()
 */
final class LaporanBencanaReason extends Enum
{
    /**
     * URL dasar atau token API belum dikonfigurasi.
     */
    public const NotConfigured = 'not_configured';

    /**
     * API tidak menjawab dalam batas waktu.
     */
    public const Timeout = 'timeout';

    /**
     * Kegagalan koneksi: DNS, TCP, atau TLS.
     */
    public const ConnectionFailed = 'connection_failed';

    /**
     * Status 5xx.
     */
    public const ServiceUnavailable = 'http_5xx';

    /**
     * Status 4xx selain 404 pada endpoint detail (404 detail diperlakukan
     * sebagai "tidak ditemukan", bukan `unavailable` — lihat kontrak §2).
     */
    public const ClientError = 'client_error';

    /**
     * Pesan yang ditampilkan ke pengguna akhir untuk semua penyebab di atas.
     * WAJIB generik — jangan pernah menyertakan detail teknis (FR-010).
     */
    public static function userMessage(): string
    {
        return config('laporanbencana.unavailable_message')
            ?? 'Data sementara tidak tersedia. Silakan coba lagi nanti.';
    }
}
