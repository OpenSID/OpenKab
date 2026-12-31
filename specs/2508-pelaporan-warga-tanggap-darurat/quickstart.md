# Quickstart: Validasi Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

Panduan ini memvalidasi SC-001–SC-006 secara manual setelah implementasi (`/speckit.implement`)
selesai. Tidak berisi kode implementasi — lihat `data-model.md` dan `contracts/` untuk desain,
`tasks.md` (setelah `/speckit.tasks`) untuk langkah build.

## Prasyarat

- Migrasi sudah dijalankan: `php artisan migrate` (menambahkan `laporan_bencana_sync_states` dan
  `notifications` — keduanya aditif, lihat `plan.md` Constitution Check).
- Permission `laporan-bencana-read` sudah di-assign ke role uji (mis. `admin` atau role BPBD yang
  relevan) via migrasi `add_laporan_bencana_permission_and_menu.php`.
- `LaporanBencanaApiService` di-mock lewat `Http::fake()` saat test otomatis (Constitution II) —
  untuk validasi manual di lingkungan lokal, gunakan data uji yang dikembalikan `Http::fake()`
  dalam skenario Tinker/seeder sementara, **bukan** memanggil database gabungan sungguhan (belum
  tersedia untuk diuji, lihat research.md R3).

## Skenario 1 — Daftar hanya menampilkan laporan terverifikasi (SC-001)

1. Siapkan respons API palsu berisi 2 laporan: satu `status: diverifikasi`, satu `status: baru`.
2. Login sebagai user berizin `laporan-bencana-read`, buka menu "Laporan Bencana".
3. **Expected**: hanya laporan `diverifikasi` yang tampil, terurut dari `diverifikasi_pada`
   terbaru; laporan `baru` tidak tampil sama sekali (FR-002).
4. Kosongkan respons API (`data: []`) dan muat ulang halaman.
5. **Expected**: pesan "belum ada laporan" yang ramah, bukan daftar kosong tanpa penjelasan
   (FR-002 Acceptance Scenario 4).

## Skenario 2 — Notifikasi tanpa duplikat (SC-002)

1. Jalankan `php artisan laporan-bencana:sync` dengan respons API berisi 1 laporan `diverifikasi`
   baru untuk kabupaten uji.
2. **Expected**: setiap user berizin `laporan-bencana-read` menerima tepat satu notifikasi
   in-app; mengeklik notifikasi mengarah ke halaman detail laporan terkait (FR-007).
3. Jalankan lagi `laporan-bencana:sync` tanpa perubahan data (laporan yang sama, belum ada laporan
   baru lagi).
4. **Expected**: tidak ada notifikasi baru yang dibuat (FR-006) — cek tabel `notifications` tidak
   bertambah untuk laporan yang sama.
5. Ulangi dengan 2 laporan baru sekaligus dalam satu respons.
6. **Expected**: masing-masing menghasilkan notifikasi terpisah (FR-005 Acceptance Scenario 4),
   bukan satu notifikasi gabungan.

## Skenario 3 — Detail laporan lengkap (SC-006 / User Story 3)

1. Buka satu laporan `diverifikasi` dari daftar yang punya seluruh kelompok field terisi
   (identitas, dokumentasi, korban, kerusakan).
2. **Expected**: seluruh kelompok tampil dikelompokkan sesuai kategori (FR-004), termasuk
   `diverifikasi_oleh`/`diverifikasi_pada`.
3. Buka laporan lain dengan `kerusakan: []`.
4. **Expected**: kelompok "Kerusakan tingkat desa" tampil dengan label "belum diisi", bukan kosong
   tanpa keterangan (FR-004 Acceptance Scenario 3).
5. Buka laporan dengan satu item `dokumentasi` yang URL-nya sengaja rusak.
6. **Expected**: item itu menampilkan placeholder "media tidak dapat dimuat", sisa halaman tetap
   utuh (Edge Cases).

## Skenario 4 — Kontrol akses (SC-003)

1. Login sebagai user **tanpa** izin `laporan-bencana-read`.
2. **Expected**: menu "Laporan Bencana" tidak tampil di navigasi.
3. Akses URL halaman daftar/detail secara langsung.
4. **Expected**: akses ditolak (403), bukan halaman kosong (FR-008 / User Story 4).

## Skenario 5 — Degradasi saat database gabungan tidak tersedia (SC-004)

1. Konfigurasikan `Http::fake()` agar `LaporanBencanaApiService` menerima timeout/connection
   error.
2. Buka halaman daftar maupun detail.
3. **Expected**: pesan "Data sementara tidak tersedia" tampil, kerangka halaman & navigasi tetap
   utuh — bukan halaman error/stack trace (FR-010).
4. Jalankan `laporan-bencana:sync` dalam kondisi yang sama.
5. **Expected**: kegagalan tercatat di log Laravel standar (`storage/logs/laravel.log`), tidak ada
   notifikasi/alert lain yang terkirim (FR-014); `last_checked_at` di
   `laporan_bencana_sync_states` **tidak** maju (lihat `contracts/laporan-bencana-api.md` §3).

## Skenario 6 — Volume tinggi (SC-005)

1. Siapkan respons API dengan 300 laporan `diverifikasi` (paginasi aktif per
   `contracts/laporan-bencana-api.md` §1).
2. Buka halaman daftar.
3. **Expected**: halaman tetap dapat dimuat dan dipakai (paginasi/pemuatan bertahap) tanpa timeout
   atau pembekuan browser (FR-011/SC-005).

## Skenario 7 — Isolasi multi-kabupaten (FR-013)

1. Jika lingkungan uji mensimulasikan deployment OpenDesa SiapPakai (>1 `kabupaten_id` di database
   gabungan yang sama): siapkan respons API yang menyertakan laporan dari `kabupaten_id` lain.
2. Panggil `LaporanBencanaApiService` dari instance OpenKab milik satu kabupaten tertentu.
3. **Expected**: hanya laporan dengan `kabupaten_id` milik instance tersebut yang pernah
   diteruskan ke query (`kabupaten_id` selalu dikirim di parameter, lihat kontrak §1) — laporan
   kabupaten lain tidak pernah diminta/ditampilkan (Edge Cases, Clarifications).

## Selesai

Seluruh 7 skenario di atas lulus → SC-001 s/d SC-006 terpenuhi (SC-006 adalah agregat: seluruh
Acceptance Scenario User Story 1–4 di `spec.md`). Lanjut ke `/speckit.tasks` jika belum, atau
`/speckit.implement` jika `tasks.md` sudah ada.
