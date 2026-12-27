# Desain Arsitektur Sistem: Alur Informasi Bencana

**Tanggal**: 2026-12-27
**Status**: Draft desain awal (pra-spec) — hasil diskusi pendekatan tingkat tinggi
**Konteks**: Lanjutan dari riset pemangku kepentingan ([01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md)). Dokumen ini fokus pada **bagaimana** sistem-sistem yang ada/direncanakan bisa saling terhubung untuk mendukung alur informasi bencana, bukan riset pemangku kepentingan itu sendiri.

## 1. Lanskap sistem

Topologi yang jadi dasar desain ini (dikonfirmasi langsung oleh pemilik produk, bukan hasil riset eksternal):

| Level | Sistem | Peran |
|---|---|---|
| Desa | **OpenSID** | Aplikasi web admin desa (sudah ada) |
| Desa | **LayananDesa** (mobile) | Aplikasi untuk **warga** — termasuk pelaporan kejadian |
| Desa | **KelolaDesa** (mobile) | Aplikasi untuk **perangkat desa** — verifikasi & konsolidasi laporan |
| Desa → semua di atas | **database gabungan** | Database multi-tenant bersama, **satu instance per kabupaten**, dibaca/ditulis oleh OpenSID + LayananDesa + KelolaDesa |
| Kecamatan | **OpenDK** | Membaca dari database gabungan (lewat API) |
| Kabupaten (Pemda) | **OpenKab** | Membaca dari database gabungan (lewat API) |

Catatan penting: karena **database gabungan adalah instance per kabupaten** (bukan satu instance nasional multi-tenant lintas kabupaten), tidak ada masalah isolasi data lintas-tenant yang perlu didesain — lingkup OpenKab (satu kabupaten) **sudah otomatis** sama dengan lingkup database gabungan yang ia akses.

## 2. Pola arsitektur yang direkomendasikan: ikuti pola "API Satu Data" yang sudah ada

OpenKab **sudah punya preseden langsung** untuk pola "baca data dari sumber eksternal bersama, tanpa tabel lokal baru" — dipakai di beberapa fitur DataSpasial (`specs/2503-dataspasial-integration`, `2504-pengelola-skema-editor`, `2505-penerbitan-adopsi-skema`, `2507-peta-gabungan-dashboard`):

- Tidak ada tabel MySQL baru di OpenKab untuk data domain (sektor/skema/isian di kasus DataSpasial).
- Akses ke API eksternal lewat kelas service khusus (mis. `DataSpasialApiService`), menggunakan Laravel HTTP client (Guzzle).
- Hak akses diatur lewat `spatie/laravel-permission` (mis. `dataspasial-skema-read`/`-write`).
- MySQL lokal OpenKab hanya menyimpan user/session/pengaturan/peran-izin.

**Rekomendasi**: fitur Laporan Bencana mengikuti pola yang identik:

- Skema **"Laporan Bencana"** baru (net new — belum ada skema insiden/pengaduan yang bisa dipakai ulang) didefinisikan di database gabungan, bukan di OpenKab.
- OpenKab mengakses lewat **`LaporanBencanaApiService`** baru (atau nama serupa), ditempatkan sejajar dengan `DataSpasialApiService`.
- Permission baru: `laporan-bencana-read` / `laporan-bencana-write` (pola sama seperti `dataspasial-*`).
- **Tidak ada tabel baru di OpenKab** untuk data laporan bencana itu sendiri — konsisten dengan aturan emas di `AGENTS.md` soal migrasi database.

Alasan memilih pola ini daripada mendesain pola baru: mengurangi risiko desain (sudah teruji di 4 fitur lain), konsisten untuk tim yang sudah familiar dengan pola tersebut, dan mempercepat implementasi karena kerangka kerja (HTTP client wrapper, caching, permission gate) sudah ada contohnya.

## 3. Fakta yang sudah dikonfirmasi

| Pertanyaan | Jawaban | Implikasi desain |
|---|---|---|
| Lingkup tenant database gabungan | **Per-kabupaten** (bukan nasional) | Tidak perlu desain isolasi data lintas-kabupaten; permission di OpenKab cukup dibatasi per-role, tidak perlu per-tenant |
| Skema insiden/pengaduan existing? | **Tidak ada — net new** | Skema "Laporan Bencana" perlu didesain dari nol (lihat bagian 4) |
| Cara OpenDK/OpenKab akses database gabungan | **Lewat API layer**, bukan koneksi DB langsung | Konfirmasi pola `*ApiService` di atas adalah pendekatan yang tepat, bukan sekadar asumsi |

## 4. Pertanyaan desain terbuka (urutan prioritas)

Ini yang perlu dijawab sebelum desain bisa cukup matang untuk masuk ke `/speckit.specify`:

1. **Model status/lifecycle laporan** — alur status yang diusulkan sebagai titik awal diskusi:
   `baru (warga)` → `diverifikasi (perangkat desa)` → `diteruskan (BPBD)` → `ditindaklanjuti` → `selesai`.
   Siapa yang berwenang memindahkan status yang mana? Apakah warga bisa melihat status laporannya sendiri (transparansi, salah satu keluhan asal masalah di riset bagian 1)?
2. **Mekanisme notifikasi ke OpenKab/BPBD** — apakah perlu *push* (webhook dari database gabungan → job yang memicu alert ke Pusdalops-PB), atau dashboard yang dicek aktif oleh staf BPBD (mirip pola InAWARE) cukup untuk v1?
3. **Taksonomi jenis & tingkat keparahan bencana** — pakai klasifikasi BNPB yang sudah ada (banjir/longsor/gempa/dll., dari DIBI — lihat riset bagian 1), atau taksonomi lebih sederhana untuk v1?
4. **Pemetaan hak akses di OpenKab** — siapa yang berhak melihat Laporan Bencana: hanya user bertanda BPBD, atau juga OPD anggota Posko PDB (Dinas Sosial, Dinas Kesehatan, Dinas PU, dll. — riset bagian 4)? Apakah perlu role baru atau cukup extend role yang sudah ada?

## 5. Hal yang sengaja belum didesain di tahap ini

- Skema field lengkap untuk entitas Laporan Bencana (field apa saja yang ditangkap dari warga vs. yang ditambahkan perangkat desa saat verifikasi) — menunggu jawaban pertanyaan #1 dan #3 di atas.
- Integrasi dengan jalur citizen-sourced eksternal (PetaBencana.id/BencanaBot dkk — riset bagian 6 & 7). Ini pertanyaan desain terpisah: apakah OpenKab/database gabungan sebaiknya juga menyerap sinyal dari jalur warga-langsung itu, atau cukup fokus ke jalur institusional OpenSID-ekosistem dulu untuk v1.
- Spesifikasi API kontrak (request/response shape) untuk `LaporanBencanaApiService` — menunggu skema di database gabungan disepakati oleh pemilik repo tersebut.

## Sumber

- [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md) — riset pemangku kepentingan & sistem eksisting yang mendasari dokumen ini.
- `AGENTS.md` (root repo) — pola arsitektur "API Satu Data" & aturan migrasi database OpenKab.
- `specs/2503-dataspasial-integration/`, `specs/2504-pengelola-skema-editor/`, `specs/2505-penerbitan-adopsi-skema/`, `specs/2507-peta-gabungan-dashboard/` — preseden pola arsitektur yang direkomendasikan di bagian 2.
- Topologi sistem (OpenSID/LayananDesa/KelolaDesa/database gabungan/OpenDK/OpenKab) dan jawaban di bagian 3 — dikonfirmasi langsung dalam diskusi, bukan hasil riset dokumen/web.
