<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app: satu laporan bencana baru mencapai status
 * `diverifikasi` (FR-005/FR-006/FR-007).
 *
 * Channel `database` saja (Assumptions spec.md — email/WhatsApp/SMS di luar
 * slice ini). Payload mengikuti subset kontrak 04 §5.1, cukup untuk
 * merender item notifikasi + tautan ke detail (lihat data-model.md
 * `Notifikasi.data`).
 */
class LaporanBencanaDiverifikasi extends Notification
{
    /**
     * @param  array<string, mixed>  $laporan
     */
    public function __construct(protected array $laporan) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(mixed $notifiable): array
    {
        return [
            'id_laporan' => $this->laporan['id'] ?? null,
            'jenis_bencana_kode' => $this->laporan['jenis_bencana_kode'] ?? null,
            'lokasi' => $this->laporan['lokasi'] ?? null,
            'tautan_detail' => route('laporan-bencana.show', $this->laporan['id'] ?? ''),
        ];
    }
}
