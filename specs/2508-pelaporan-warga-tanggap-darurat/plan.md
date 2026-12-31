# Implementation Plan: Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

**Branch**: `2508-pelaporan-warga-tanggap-darurat` | **Date**: 2026-12-31 | **Spec**: [spec.md](./spec.md)

**Note**: This template is filled in by the `/speckit-plan` command; its definition describes the execution workflow.

## Summary

OpenKab menampilkan (read-only) laporan bencana warga yang sudah diverifikasi perangkat desa, dan
mengirim notifikasi in-app ke BPBD/Pusdalops-PB kabupaten saat laporan baru mencapai status
`diverifikasi`. Pendekatan teknis: satu service baca-saja baru (`LaporanBencanaApiService`,
mengikuti pola `DataSpasialApiService` yang sudah ada) yang memanggil API database gabungan;
sebuah scheduled job (Laravel Task Scheduling, pola yang sama dengan `otp:cleanup` yang sudah ada)
yang polling laporan `diverifikasi` baru per `kabupaten_id` dan membuat Laravel Notification
(channel `database`); dan satu permission baru `laporan-bencana-read`. Data laporan itu sendiri
tidak pernah disalin ke OpenKab (Constitution III) — hanya dua tabel lokal housekeeping yang
ditambahkan: cursor polling per kabupaten, dan tabel standar `notifications` milik Laravel sendiri
(belum pernah dipakai di codebase ini).

## Technical Context

**Language/Version**: PHP 8.4

**Primary Dependencies**: Laravel 13 (HTTP client/Guzzle, Task Scheduling, Notifications),
`spatie/laravel-permission` (permission `laporan-bencana-read`), `ben-sampo/laravel-enum` (status/
reason enums, pola sama `DataSpasialStatus`/`DataSpasialReason`)

**Storage**: MySQL. **Tidak ada tabel baru untuk data domain laporan bencana itu sendiri**
(Constitution III / FR-001) — data tetap dibaca live dari database gabungan lewat
`LaporanBencanaApiService`. Dua tabel lokal housekeeping baru:
1. `laporan_bencana_sync_states` — cursor/timestamp polling per `kabupaten_id` (FR-005/FR-013).
2. `notifications` — tabel standar channel `database` milik Laravel Notifications; **belum ada**
   di codebase ini (lihat research.md R6) karena belum ada fitur lain yang memakai notifikasi
   in-app.

**Testing**: Pest (`tests/Feature/LaporanBencana/`), trait `DatabaseTransactions` (Constitution
II), `Http::fake()` untuk seluruh panggilan ke `LaporanBencanaApiService` — tidak ada test yang
memanggil database gabungan sungguhan (lihat research.md R3 soal endpoint yang belum tersedia
untuk diuji secara nyata).

**Target Platform**: Web server (OpenKab monolith), kedua skenario deployment (Diskominfo 1:1 per
kabupaten, dan OpenDesa SiapPakai multi-kabupaten per instance — lihat Clarifications di spec.md).

**Project Type**: Web (server-rendered Blade + AdminLTE 4, pola sama seperti fitur DataSpasial yang
sudah ada).

**Performance Goals**: SC-001 — perubahan status ke `diverifikasi` tampil di OpenKab dalam ≤5 menit
(satu interval polling). SC-005 — daftar tetap dapat dimuat dengan dataset uji 300 laporan tanpa
timeout/freeze.

**Constraints**: Read-only, tidak ada aksi tulis (FR-009). Tidak ada tabel baru untuk data laporan
itu sendiri (FR-001). Filter wajib per `kabupaten_id` (FR-013). Degradasi anggun — pesan generik,
bukan halaman error, saat database gabungan tidak tersedia (FR-010). Observability dibatasi ke
logging standar Laravel saja, tanpa alerting aktif baru (FR-014/Constitution VI).

**Scale/Scope**: 4 user story (2×P1, 2×P2), 14 functional requirement, 1 permission baru, 1
scheduled job baru, 2 tabel lokal baru (housekeeping, bukan data domain).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Prinsip | Status | Catatan |
|---|---|---|
| I. Database Safety | PASS | Kedua tabel baru murni `CREATE` aditif lewat migrasi baru; tidak ada `migrate:fresh`/`refresh`/`db:wipe` di jalur implementasi manapun. |
| II. Test Isolation | PASS | Seluruh test memakai `DatabaseTransactions`; `LaporanBencanaApiService` di-mock lewat `Http::fake()` (lihat research.md R3) — tidak ada panggilan ke sistem nyata dalam test. |
| III. External Data Stays External | PASS (dengan 1 catatan di Complexity Tracking) | Data laporan bencana itu sendiri tetap 100% dibaca live, tidak disalin. Dua tabel baru (`laporan_bencana_sync_states`, `notifications`) adalah housekeeping operasional OpenKab sendiri — eksplisit diperbolehkan oleh prinsip ini — bukan salinan data domain. `notifications` tetap dicatat di Complexity Tracking karena ini genuinely tabel baru pertama kali di codebase, meski bukan pelanggaran. |
| IV. Spec-Driven Change | PASS | Plan ini mengikuti spec.md yang sudah melalui `/speckit-clarify`; lanjut ke `/speckit-tasks` setelah Phase 1. |
| V. Destructive Ops Need Confirmation | PASS | Tidak ada operasi destruktif di scope implementasi fitur ini. |
| VI. Observability Baseline | PASS | FR-014 sudah eksplisit membatasi ke logging standar Laravel, konsisten dengan prinsip ini — tidak ada infrastruktur alerting baru yang diusulkan. |
| Technology Stack | PASS | Seluruh dependency yang dipakai (Laravel 13, spatie/laravel-permission, ben-sampo/laravel-enum, Guzzle via HTTP client) sudah ada di stack yang dipin konstitusi; tidak ada library baru yang diperkenalkan. |
| Development Workflow | PASS (berlaku saat implementasi) | Migrasi baru WAJIB di-preview `--pretend` sebelum dijalankan (keduanya additive, tapi tetap ikuti prosedur); lint `pint` dan `/code-review` sebelum merge, sesuai gate yang sudah ditetapkan. |

**Hasil**: Tidak ada pelanggaran yang butuh justifikasi penuh — satu catatan non-blocking (tabel
`notifications`) tercatat di Complexity Tracking untuk transparansi, bukan karena melanggar
prinsip manapun.

*(Re-checked post-design setelah Phase 1 — lihat bagian akhir dokumen ini.)*

## Project Structure

### Documentation (this feature)

```text
specs/2508-pelaporan-warga-tanggap-darurat/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── laporan-bencana-api.md
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
app/
├── Services/
│   ├── LaporanBencanaApiService.php      # pola sama DataSpasialApiService — baca-saja, tak pernah throw ke caller
│   └── LaporanBencanaResult.php          # value object pola sama DataSpasialResult (data/empty/unavailable)
├── Enums/
│   ├── LaporanBencanaStatus.php          # baru/diverifikasi (nilai yang DIBACA, bukan didefinisikan ulang — lihat kontrak 04 §4)
│   └── LaporanBencanaReason.php          # alasan unavailable, pola sama DataSpasialReason
├── Exceptions/
│   └── LaporanBencanaUnavailableException.php  # pola sama DataSpasialUnavailableException
├── Models/
│   └── LaporanBencanaSyncState.php       # Eloquent model utk tabel housekeeping baru (cursor polling)
├── Notifications/
│   └── LaporanBencanaDiverifikasi.php    # Laravel Notification, channel database
├── Console/Commands/
│   └── SyncLaporanBencana.php            # dijadwalkan via routes/console.php, pola sama otp:cleanup
└── Http/Controllers/LaporanBencana/
    ├── LaporanBencanaController.php      # index (daftar) + show (detail)
    └── ...

database/migrations/
├── ..._create_laporan_bencana_sync_states_table.php
├── ..._create_notifications_table.php            # standar Laravel, belum ada di codebase ini
└── ..._add_laporan_bencana_permission_and_menu.php  # pola sama add_dataspasial_desa_permission_and_menu.php

resources/views/laporan-bencana/
├── index.blade.php
├── show.blade.php
└── unavailable.blade.php                 # pola sama resources/views/dataspasial/unavailable.blade.php

routes/
├── web.php             # grup route baru, middleware permission:laporan-bencana-read
└── console.php         # tambah Schedule::command('laporan-bencana:sync')->...

tests/Feature/LaporanBencana/
├── LaporanBencanaListTest.php
├── LaporanBencanaDetailTest.php
├── LaporanBencanaPermissionTest.php
├── LaporanBencanaUnavailableTest.php
└── SyncLaporanBencanaNotificationTest.php
```

**Structure Decision**: Mengikuti struktur Laravel monolith yang sudah ada (bukan struktur
multi-project) — setiap direktori di atas adalah penambahan sejajar dengan modul `DataSpasial`
yang sudah ada (`app/Services/DataSpasialApiService.php`, `app/Http/Controllers/DataSpasial/`,
`resources/views/dataspasial/`), bukan struktur baru.

## Complexity Tracking

> **Fill ONLY if Constitution Check has violations that must be justified**

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|---------------------------------------|
| Tabel baru `notifications` (bukan pelanggaran Constitution III, tapi tabel genuinely baru) | Laravel Notification channel `database` — satu-satunya mekanisme notifikasi in-app yang diminta FR-005/FR-006/FR-007 — secara bawaan butuh tabel ini; belum ada fitur lain di codebase yang memakainya. | Menyimpan notifikasi di cache/session ditolak: tidak tahan restart (melanggar semangat FR-005 soal cursor yang "bertahan lintas restart/deploy") dan tidak queryable untuk UI daftar notifikasi pengguna. |

## Post-Design Constitution Re-Check

Setelah Phase 1 (data-model.md, contracts/, quickstart.md — lihat di bawah), tidak ada desain baru
yang memperkenalkan tabel, dependency, atau pola tambahan di luar yang sudah dievaluasi di atas.
Seluruh gate pada tabel Constitution Check di atas **tetap PASS** tanpa perubahan.
