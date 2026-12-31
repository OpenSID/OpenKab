---

description: "Task list template for feature implementation"
---

# Tasks: Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

**Input**: Design documents from `specs/2508-pelaporan-warga-tanggap-darurat/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (semua ada)

**Tests**: Disertakan secara eksplisit — TDD diminta (tes ditulis dan harus GAGAL dulu sebelum
kode implementasi ditulis, lihat Constitution Principle VII, dan forward-looking terhadap
Prinsip VIII "Secure-by-Default" yang masih menunggu merge di PR #1357).

**Organization**: Task dikelompokkan per user story (spec.md) agar tiap story bisa diimplementasi
dan diuji secara independen.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Bisa dikerjakan paralel (file berbeda, tidak bergantung task lain yang belum selesai)
- **[Story]**: User story mana task ini milik (US1–US4, sesuai spec.md)
- Setiap task menyertakan path file pasti

## Path Conventions

Laravel monolith (lihat plan.md "Structure Decision") — `app/`, `database/migrations/`,
`resources/views/`, `routes/`, `tests/Feature/` di root repo.

---

## Phase 1: Setup

**Purpose**: Berkas dasar yang dipakai semua story, belum menyentuh database.

- [ ] T001 Buat `config/laporanbencana.php` (timeout, cache_ttl, cache_store, cache_prefix,
      path_prefix `/api/v1/laporan-bencana`, unavailable_message) — pola sama
      `config/dataspasial.php`, keputusan base URL/kredensial sama dengan `DataSpasialApiService`
      per research.md R1.
- [ ] T002 [P] Buat `app/Enums/LaporanBencanaStatus.php` (ben-sampo/laravel-enum) dengan nilai
      `baru`/`diverifikasi` — mengimplementasikan `data-model.md` `LaporanBencana.status`
      (dibaca, bukan ditulis — lihat FR-009/FR-012).
- [ ] T003 [P] Buat `app/Enums/LaporanBencanaReason.php` (ben-sampo/laravel-enum) mengikuti pola
      `DataSpasialReason`, untuk alasan `LaporanBencanaResult::unavailable()` (research.md R2).

**Checkpoint**: Konfigurasi & enum dasar siap, belum ada yang bergantung padanya.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Infrastruktur yang WAJIB selesai sebelum story manapun dikerjakan.

**⚠️ CRITICAL**: Tidak ada task User Story yang boleh dimulai sebelum phase ini selesai.

- [ ] T004 Buat migrasi `database/migrations/..._create_laporan_bencana_sync_states_table.php` —
      kolom `kabupaten_id` (string, **unique** — satu baris per kabupaten, lihat `data-model.md`
      `LaporanBencanaSyncState.kabupaten_id`, mendukung deployment multi-kabupaten FR-013),
      `last_checked_at` (timestamp, **nullable** — `null` berarti belum pernah polling, lihat
      `data-model.md` `LaporanBencanaSyncState.last_checked_at`), timestamps. Additive-only,
      preview dengan `--pretend` (Constitution Principle I).
- [ ] T005 Buat migrasi `database/migrations/..._create_notifications_table.php` — tabel standar
      channel `database` Laravel Notifications, **belum ada** di codebase ini (research.md R6).
- [ ] T006 [P] Buat `app/Models/LaporanBencanaSyncState.php` — Eloquent model, `$fillable`
      `kabupaten_id`/`last_checked_at`, cast `last_checked_at` ke `datetime` (depends on T004).
- [ ] T007 [P] Buat `app/Exceptions/LaporanBencanaUnavailableException.php` mengikuti pola
      `DataSpasialUnavailableException` (research.md R2) — penanda internal, tidak pernah lepas
      ke controller.
- [ ] T008 Buat `app/Services/LaporanBencanaResult.php` — value object meniru `DataSpasialResult`
      (`data()`/`empty()`/`unavailable()`, `isData()`/`isEmpty()`/`isUnavailable()`,
      `userMessage()`, `logContext()`), per research.md R2 (depends on T003).
- [ ] T009 Buat `app/Services/LaporanBencanaApiService.php` — base URL
      `config('app.databaseGabunganUrl')` + token `Setting::database_gabungan_api_key`, **tidak**
      extends `BaseApiService` (research.md R1/R2); kerangka method `daftar()`/`detail($id)`
      sesuai `contracts/laporan-bencana-api.md` (depends on T001, T007, T008).
- [ ] T010 Buat migrasi
      `database/migrations/..._add_laporan_bencana_permission_and_menu.php` — permission
      `laporan-bencana-read`/`laporan-bencana-write` + entri menu, pola sama
      `2026_11_17_000001_add_dataspasial_desa_permission_and_menu.php` (FR-008/FR-009).

**Checkpoint**: Fondasi siap — implementasi user story bisa dimulai (paralel bila staf cukup).

---

## Phase 3: User Story 1 — Melihat daftar laporan bencana terverifikasi (Priority: P1) 🎯 MVP

**Goal**: BPBD/Pusdalops-PB melihat daftar laporan berstatus `diverifikasi`, terurut terbaru.

**Independent Test**: Login sebagai user berizin `laporan-bencana-read`, buka menu, verifikasi
hanya laporan `diverifikasi` yang tampil.

### Tests for User Story 1 ⚠️

> **Tulis tes ini LEBIH DULU, pastikan GAGAL sebelum implementasi (Constitution Principle VII).**

- [ ] T011 [P] [US1] Contract test `LaporanBencanaApiService::daftar()` — filter
      `status=diverifikasi`&`kabupaten_id` (FR-002, FR-013), memakai `Http::fake()`
      (Constitution Principle II) — menguji enum `LaporanBencanaStatus` dari T002, di
      `tests/Feature/LaporanBencana/LaporanBencanaApiServiceDaftarTest.php`.
- [ ] T012 [P] [US1] Feature test halaman daftar — baris menampilkan jenis bencana/lokasi/waktu
      kejadian/ringkasan korban/status (FR-003), pesan "belum ada laporan" saat kosong (FR-002
      Acceptance Scenario 4), terurut `diverifikasi_pada` terbaru (FR-002), di
      `tests/Feature/LaporanBencana/LaporanBencanaListTest.php`.

### Implementation for User Story 1

- [ ] T013 [US1] Implementasikan `LaporanBencanaApiService::daftar()` — panggil
      `GET /api/v1/laporan-bencana` per `contracts/laporan-bencana-api.md` §1, kembalikan
      `LaporanBencanaResult` (depends on T008, T009).
- [ ] T014 [US1] Implementasikan `LaporanBencanaController::index()` di
      `app/Http/Controllers/LaporanBencana/LaporanBencanaController.php` (depends on T013).
- [ ] T015 [US1] Buat `resources/views/laporan-bencana/index.blade.php` — field baris per FR-003,
      state kosong per FR-002 Acceptance Scenario 4.
- [ ] T016 [US1] Buat `resources/views/laporan-bencana/unavailable.blade.php` (pola sama
      `resources/views/dataspasial/unavailable.blade.php`) + sambungkan di
      `LaporanBencanaController::index()` saat `LaporanBencanaResult::isUnavailable()` (FR-010).
- [ ] T017 [US1] Tambahkan paginasi pada `daftar()`/`index()` — FR-011, SC-005 (dataset uji 300
      laporan tetap termuat tanpa timeout/freeze).
- [ ] T018 [US1] Daftarkan route `GET /laporan-bencana` di `routes/web.php`, middleware
      `permission:laporan-bencana-read` + `throttle` (penyelarasan maju Constitution Principle VIII
      Secure-by-Default, PR #1357 — route baru yang menerima input pengguna MUST memakai rate
      limiting default) (FR-008) (depends on T010, T014).

**Checkpoint**: User Story 1 fungsional & teruji independen (MVP).

---

## Phase 4: User Story 2 — Notifikasi saat laporan baru terverifikasi (Priority: P1)

**Goal**: BPBD/Pusdalops-PB menerima notifikasi in-app saat laporan baru mencapai `diverifikasi`.

**Independent Test**: Simulasikan transisi `baru`→`diverifikasi` di data uji, jalankan job
polling, verifikasi notifikasi muncul dalam interval yang dikonfigurasi.

### Tests for User Story 2 ⚠️

> **Tulis tes ini LEBIH DULU, pastikan GAGAL sebelum implementasi.**

- [ ] T019 [P] [US2] Feature test dedup notifikasi — tidak ada notifikasi duplikat pada run tanpa
      perubahan baru (FR-006), satu notifikasi per laporan baru saat beberapa terverifikasi
      sekaligus (FR-005 Acceptance Scenario 4), notifikasi mengarah ke halaman detail (FR-007), di
      `tests/Feature/LaporanBencana/SyncLaporanBencanaNotificationTest.php`.
- [ ] T020 [P] [US2] Feature test cursor polling — `data-model.md`
      `LaporanBencanaSyncState.kabupaten_id` (unique, satu baris per kabupaten, FR-013) dan
      `LaporanBencanaSyncState.last_checked_at` (nullable — run pertama ambil semua laporan
      `diverifikasi` tanpa batas bawah waktu), di
      `tests/Feature/LaporanBencana/LaporanBencanaSyncStateTest.php`.
- [ ] T021 [P] [US2] Feature test kegagalan API — `Log::error()` terpanggil dan `last_checked_at`
      **tidak** maju saat `LaporanBencanaApiService` unavailable (FR-014,
      `contracts/laporan-bencana-api.md` §3), tidak ada alert channel lain, di
      `tests/Feature/LaporanBencana/SyncLaporanBencanaUnavailableTest.php`.

### Implementation for User Story 2

- [ ] T022 [US2] Implementasikan `app/Console/Commands/SyncLaporanBencana.php` — muat/buat
      `LaporanBencanaSyncState` per `kabupaten_id`, panggil `daftar()` dengan
      `diperbarui_sejak`, buat notifikasi per laporan baru (FR-005), `last_checked_at` hanya maju
      saat sukses (depends on T006, T009, T013).
- [ ] T023 [US2] Buat `app/Notifications/LaporanBencanaDiverifikasi.php` — `toDatabase()` payload
      sesuai `data-model.md` `Notifikasi.data` (`id_laporan`, `jenis_bencana_kode`, `lokasi`,
      `tautan_detail`) (depends on T005).
- [ ] T024 [US2] Daftarkan job terjadwal di `routes/console.php`:
      `Schedule::command('laporan-bencana:sync')->everyFiveMinutes()` (research.md R4) (depends on
      T022).
- [ ] T025 [US2] Di `SyncLaporanBencana`, kirim notifikasi ke setiap user berizin
      `laporan-bencana-read` (FR-005 Acceptance Scenario 1) (depends on T010, T022, T023).

**Checkpoint**: User Story 1 + 2 fungsional bersama.

---

## Phase 5: User Story 3 — Melihat detail satu laporan (Priority: P2)

**Goal**: BPBD/Pusdalops-PB membuka satu laporan untuk melihat detail lengkap sesuai kontrak 04 §2.

**Independent Test**: Buka satu laporan dari daftar, verifikasi seluruh kelompok field tampil.

### Tests for User Story 3 ⚠️

> **Tulis tes ini LEBIH DULU, pastikan GAGAL sebelum implementasi.**

- [ ] T026 [US3] Feature test halaman detail — kelompok identitas/dokumentasi/korban/kerusakan
      tampil (FR-004), `diverifikasi_oleh`/`diverifikasi_pada` tampil, kelompok kosong tampil
      "belum diisi" (Acceptance Scenario 3), media rusak tampil placeholder (Edge Cases), di
      `tests/Feature/LaporanBencana/LaporanBencanaDetailTest.php`.

### Implementation for User Story 3

- [ ] T027 [US3] Implementasikan `LaporanBencanaApiService::detail($id)` — panggil
      `GET /api/v1/laporan-bencana/{id}` per `contracts/laporan-bencana-api.md` §2; HTTP 404
      diperlakukan sebagai "tidak ditemukan", bukan `unavailable` (depends on T008, T009).
- [ ] T028 [US3] Implementasikan `LaporanBencanaController::show()` (depends on T027).
- [ ] T029 [US3] Buat `resources/views/laporan-bencana/show.blade.php` — field terkelompok,
      "belum diisi" untuk kelompok kosong, placeholder untuk dokumentasi rusak.
- [ ] T030 [US3] Daftarkan route `GET /laporan-bencana/{id}` di `routes/web.php`, middleware
      `permission:laporan-bencana-read` + `throttle` (penyelarasan maju Constitution Principle VIII
      Secure-by-Default, PR #1357) (depends on T010, T028).

**Checkpoint**: User Story 1 + 2 + 3 fungsional bersama.

---

## Phase 6: User Story 4 — Kontrol akses berbasis izin (Priority: P2)

**Goal**: Hanya pengguna berizin `laporan-bencana-read` yang bisa melihat menu & data.

**Independent Test**: Login tanpa izin tersebut, verifikasi menu tidak tampil & akses URL
langsung ditolak.

### Tests for User Story 4 ⚠️

> **Tulis tes ini LEBIH DULU, pastikan GAGAL sebelum implementasi.**

- [ ] T031 [US4] Feature test kontrol akses — menu tersembunyi & akses URL langsung ditolak (403)
      tanpa `laporan-bencana-read` (FR-008), akses penuh (read-only, tidak ada aksi tulis — FR-009)
      dengan izin tersebut, di
      `tests/Feature/LaporanBencana/LaporanBencanaPermissionTest.php`.

### Implementation for User Story 4

- [ ] T032 [US4] Verifikasi middleware `permission:laporan-bencana-read` terpasang di **setiap**
      route grup `laporan-bencana` (`routes/web.php`) — tidak ada route yang terjangkau tanpa itu
      (depends on T018, T030).
- [ ] T033 [US4] Verifikasi visibilitas menu mengikuti `laporan-bencana-read` lewat migrasi T010
      (pola `Modul::Menu`).

**Checkpoint**: Seluruh 4 user story fungsional independen.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Perbaikan lintas-story sebelum fitur dinyatakan selesai.

- [ ] T034 [P] Jalankan `composer lint` (`vendor/bin/pint`) pada seluruh berkas baru fitur ini.
- [ ] T035 Jalankan 7 skenario `quickstart.md` secara end-to-end sebagai validasi manual akhir
      (SC-006 — seluruh Acceptance Scenario US1–US4 terpenuhi).

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Tidak ada dependensi — bisa mulai segera.
- **Foundational (Phase 2)**: Bergantung pada Setup — **MEMBLOKIR** seluruh user story.
- **User Stories (Phase 3–6)**: Semua bergantung pada selesainya Foundational.
  - US1 dan US3 independen satu sama lain (US3 hanya menambah `detail()`, tidak mengubah `daftar()`).
  - US2 bergantung pada `LaporanBencanaApiService::daftar()` dari US1 (T013) — tidak bisa start
    sebelum T013 selesai, meski secara konsep US2 adalah story terpisah.
  - US4 adalah verifikasi lintas route yang dibuat US1 (T018) dan US3 (T030) — secara alami
    dikerjakan setelah keduanya ada route-nya, meski testnya (T031) bisa ditulis lebih dulu.
- **Polish (Phase 7)**: Bergantung pada seluruh user story yang ingin dirilis selesai.

### Within Each User Story

- Tes WAJIB ditulis dan GAGAL dulu sebelum kode implementasi (Constitution Principle VII).
- Service/model sebelum controller; controller sebelum view; route didaftarkan terakhir per story.

### Parallel Opportunities

- T002, T003 (Setup) paralel.
- T006, T007 (Foundational) paralel setelah T004/T003 selesai.
- T011, T012 (tes US1) paralel.
- T019, T020, T021 (tes US2) paralel.
- Setelah Foundational selesai, US1 dan US3 bisa dikerjakan developer berbeda secara paralel;
  US2 menunggu T013 (bagian dari US1).

---

## Parallel Example: User Story 1

```bash
# Jalankan kedua tes User Story 1 bersamaan:
Task: "Contract test LaporanBencanaApiService::daftar() di tests/Feature/LaporanBencana/LaporanBencanaApiServiceDaftarTest.php"
Task: "Feature test halaman daftar di tests/Feature/LaporanBencana/LaporanBencanaListTest.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Selesaikan Phase 1 (Setup) dan Phase 2 (Foundational).
2. Selesaikan Phase 3 (User Story 1).
3. **STOP & VALIDASI**: uji User Story 1 independen (lihat quickstart.md Skenario 1).
4. Demo/deploy bila siap — ini sudah memberi nilai (BPBD punya satu tempat melihat laporan).

### Incremental Delivery

1. Setup + Foundational → fondasi siap.
2. + User Story 1 → uji independen → demo (MVP).
3. + User Story 2 (notifikasi) → uji independen → demo.
4. + User Story 3 (detail) → uji independen → demo.
5. + User Story 4 (kontrol akses) — sebenarnya sudah berlaku sejak T010/T018/T030 (middleware
   terpasang sejak awal); phase ini murni verifikasi, bukan penambahan rute baru.
6. Phase 7 (Polish) sebelum dinyatakan selesai (SC-006).

## Notes

- [P] = file berbeda, tidak ada dependensi yang belum selesai.
- [Story] memetakan task ke user story spec.md untuk ketertelusuran.
- Verifikasi tes GAGAL dulu sebelum implementasi (Constitution Principle VII, TDD).
- Commit setiap task atau kelompok task yang logis.
- Middleware `throttle` di T018/T030 bersifat forward-looking terhadap PR #1357 (Constitution
  Principle VIII, Secure-by-Default) — belum mengikat secara constitution sampai PR itu merge,
  tapi tidak ada alasan menunggu untuk menerapkannya, dan dipasang sejak route itu sendiri
  didaftarkan (bukan ditambal belakangan di fase Polish).
