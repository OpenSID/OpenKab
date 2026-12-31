# Phase 1 Data Model: Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

Lihat `research.md` untuk rasionalisasi tiap keputusan di bawah. Rujukan skema field lengkap:
[04-kontrak-bersama-pelaporan-warga.md §2](../../docs/info-bencana/04-kontrak-bersama-pelaporan-warga.md#2-skema-field-trimmed-dari-03-5-khusus-status-baru-dan-diverifikasi).

## Entitas yang DIBACA lewat API (tidak ada tabel OpenKab)

### LaporanBencana (DTO baca-saja)

Dibangun dari respons `LaporanBencanaApiService` — bukan Eloquent model, tidak ada tabel lokal
(Constitution III / FR-001). Representasi di OpenKab adalah array/DTO sekali-pakai per request.

| Field | Tipe | Sumber | Catatan |
|---|---|---|---|
| `id` | string | API | ID di sisi database gabungan |
| `jenis_bencana_kode` | string | API | Salah satu dari 13 kode BNPB (03 §2.2) — OpenKab tidak memvalidasi/mendefinisikan daftar ini, hanya menampilkan label |
| `waktu_kejadian` | datetime (ISO 8601) | API | |
| `lokasi.desa`, `lokasi.kecamatan`, `lokasi.kabupaten` | string | API | Dipakai juga untuk filter `kabupaten_id` (FR-013) |
| `koordinat` | {lat, lng} \| null | API | Untuk tampilan peta jika ada, di luar skop wajib FR-003 |
| `deskripsi`, `kronologis`, `penyebab` | string \| null | API | |
| `dokumentasi` | array of {type: foto\|video, url} | API | Lihat FR-004 Acceptance Scenario 2 — rusak/tidak bisa dimuat → placeholder, bukan gagal seluruh halaman |
| `ringkasan_korban` | {meninggal, hilang, luka_berat, luka_ringan, mengungsi, terdampak: int} | API | Dipakai di baris daftar (FR-003) — agregat, bukan per-individu |
| `korban` (detail) | array of {kategori, usia, jenis_kelamin, kelompok_rentan: bool} | API | Hanya dipakai di halaman detail (FR-004), kelompok "Data korban" kontrak 04 §2 |
| `kerusakan` | array of {jenis_aset, kondisi} | API | Halaman detail saja, kelompok "Kerusakan tingkat desa" |
| `status` | enum: `baru` \| `diverifikasi` | API | OpenKab hanya **membaca** nilai ini — transisi dimiliki OpenSID/KelolaDesa (FR-012); hanya `diverifikasi` yang pernah sampai ke UI (FR-002, difilter di level query API) |
| `pelapor_id` | string | API | Metadata lifecycle, kontrak 04 §2 |
| `diverifikasi_oleh` | string \| null | API | Wajib terisi untuk status `diverifikasi` (FR-004 Acceptance Scenario 4) |
| `diverifikasi_pada` | datetime \| null | API | Dipakai untuk urutan daftar (FR-002: "terurut dari `diverifikasi_pada` terbaru") dan sebagai nilai cursor polling berikutnya |

**Validasi/aturan**:
- Kelompok field yang kosong (mis. `kerusakan: []`) MUST ditampilkan dengan label "belum diisi"
  (FR-004 Acceptance Scenario 3), bukan disembunyikan atau dianggap error.
- `dokumentasi` yang gagal dimuat per-item MUST menampilkan placeholder per-item (Edge Cases),
  tidak menggagalkan DTO/halaman secara keseluruhan.

### Permission (tidak ada tabel baru — pakai tabel `spatie/laravel-permission` yang sudah ada)

| Nama | Status di slice ini |
|---|---|
| `laporan-bencana-read` | Dipakai — menentukan akses menu & seluruh halaman fitur ini (FR-008) |
| `laporan-bencana-write` | Nama disiapkan, **belum dipakai** (FR-009) |

## Entitas housekeeping OpenKab (tabel lokal baru — diperbolehkan Constitution III)

### LaporanBencanaSyncState (Eloquent, tabel `laporan_bencana_sync_states`)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint, PK | |
| `kabupaten_id` | string, **unique** | Satu baris per kabupaten yang dilayani instance ini (R5) — mendukung deployment multi-kabupaten OpenDesa SiapPakai maupun 1:1 Diskominfo |
| `last_checked_at` | timestamp, nullable | Cursor polling terakhir (FR-005); `null` berarti belum pernah polling — job pertama MUST memperlakukan ini sebagai "ambil semua laporan `diverifikasi` yang ada" tanpa batas bawah waktu |
| `created_at`, `updated_at` | timestamp | |

**Lifecycle**: dibuat (upsert) oleh job `laporan-bencana:sync` (FR-005) saat kabupaten_id baru
pertama kali terlihat; diperbarui setiap job selesai berjalan sukses. Tidak pernah dibaca/ditulis
oleh request user biasa (murni state internal job).

### Notifikasi (Laravel Notification, channel `database`, tabel standar `notifications`)

Tabel `notifications` adalah struktur bawaan framework (lihat research.md R6), bukan tabel
custom — kolom relevan untuk fitur ini:

| Kolom (bawaan) | Pemakaian di fitur ini |
|---|---|
| `type` | `App\Notifications\LaporanBencanaDiverifikasi` |
| `notifiable_type`/`notifiable_id` | User penerima (setiap user berizin `laporan-bencana-read` saat job berjalan — FR-005 Acceptance Scenario 1) |
| `data` (JSON) | `{"id_laporan": "...", "jenis_bencana_kode": "...", "lokasi": {...}, "tautan_detail": "..."}` — subset payload kontrak 04 §5.1, cukup untuk render item notifikasi + link (FR-007) |
| `read_at` | Dikelola bawaan Laravel — tidak ada FR khusus di slice ini soal "read/unread", dipakai apa adanya |

**Aturan dedup (FR-006)**: job `laporan-bencana:sync` MUST hanya memproses laporan dengan
`diverifikasi_pada` lebih baru dari `laporan_bencana_sync_states.last_checked_at` milik
`kabupaten_id` yang sama — ini yang menjamin tidak ada notifikasi duplikat di pemeriksaan
berikutnya, bukan deduplikasi berbasis isi notifikasi.

## State yang DIMILIKI sistem lain (didokumentasikan untuk konteks, tidak diimplementasikan di sini)

`status`: `baru` → `diverifikasi` (lihat kontrak 04 §4) — transisi ini terjadi di OpenSID/KelolaDesa.
OpenKab hanya pernah melihat kedua nilai sebagai hasil baca, tidak pernah menulisnya (FR-009,
FR-012).
