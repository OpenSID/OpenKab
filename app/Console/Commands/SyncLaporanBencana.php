<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Identitas;
use App\Models\LaporanBencanaSyncState;
use App\Models\User;
use App\Notifications\LaporanBencanaDiverifikasi;
use App\Services\LaporanBencanaApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Job terjadwal: periksa laporan bencana yang baru mencapai `diverifikasi`
 * sejak pemeriksaan terakhir, dan kirim notifikasi in-app (FR-005/FR-006/
 * FR-007). Didaftarkan di `routes/console.php` lewat
 * `Schedule::command('laporan-bencana:sync')->everyFiveMinutes()`
 * (research.md R4) — pola sama `otp:cleanup`.
 */
class SyncLaporanBencana extends Command
{
    protected $signature = 'laporan-bencana:sync';

    protected $description = 'Periksa laporan bencana diverifikasi baru dan kirim notifikasi in-app (FR-005)';

    public function __construct(protected LaporanBencanaApiService $laporanBencana)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $kabupatenId = Identitas::first()?->kode_kabupaten;

        if ($kabupatenId === null) {
            Log::warning('LaporanBencana: job sync dilewati, identitas kabupaten belum diatur');

            return self::SUCCESS;
        }

        $state = LaporanBencanaSyncState::firstOrCreate(['kabupaten_id' => $kabupatenId]);

        $result = $this->laporanBencana->daftar(array_filter([
            'kabupaten_id' => $kabupatenId,
            'diperbarui_sejak' => $state->last_checked_at?->toIso8601String(),
        ], static fn ($value) => $value !== null));

        // FR-014: kegagalan dicatat lewat logging standar, `last_checked_at`
        // TIDAK dimajukan supaya laporan yang terlewat saat API down tetap
        // terambil di percobaan berikutnya (kontrak §3).
        if ($result->isUnavailable()) {
            Log::error('LaporanBencana: job sync gagal mengambil data', $result->logContext('laporan-bencana:sync'));

            return self::FAILURE;
        }

        if ($result->isData()) {
            $penerima = $this->penerimaNotifikasi();

            foreach ($result->data as $laporan) {
                foreach ($penerima as $user) {
                    $user->notify(new LaporanBencanaDiverifikasi($laporan));
                }
            }
        }

        // Cursor hanya dimajukan saat panggilan API benar-benar sukses
        // (FR-006) — dedup bergantung pada `diperbarui_sejak` di permintaan
        // berikutnya, bukan pengecekan ulang di sisi OpenKab.
        $state->update(['last_checked_at' => now()]);

        return self::SUCCESS;
    }

    /**
     * Setiap user berizin `laporan-bencana-read`, lintas team (FR-005
     * Acceptance Scenario 1). Spatie permission mode "teams" mengharuskan
     * konteks team di-set eksplisit sebelum `can()` dievaluasi per user.
     *
     * @return Collection<int, User>
     */
    protected function penerimaNotifikasi(): Collection
    {
        $penerima = User::all()->filter(function (User $user): bool {
            $teamId = $user->getTeamId();

            if ($teamId === null) {
                return false;
            }

            setPermissionsTeamId($teamId);

            return $user->can('laporan-bencana-read');
        })->values();

        setPermissionsTeamId(null);

        return $penerima;
    }
}
