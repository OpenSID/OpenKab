# Feature Specification: Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

**Feature Branch**: `2508-pelaporan-warga-tanggap-darurat` *(nomor provisional — belum diverifikasi terhadap slot yang mungkin sudah dipakai branch/PR lain)*
**Created**: 2026-12-28
**Status**: Draft
**Input**: User description: "**Komponen 1 (slice OpenKab):** Pelaporan warga langsung saat tanggap darurat. Sebagai BPBD/Pusdalops-PB kabupaten, saya ingin melihat daftar dan detail laporan bencana warga yang sudah diverifikasi oleh perangkat desa (lewat OpenSID/KelolaDesa), dan mendapat notifikasi saat laporan baru masuk, agar saya tidak lagi bergantung pada informasi yang terlambat/tidak akurat dari desa (lihat 01-riset-sistem-dan-pemangku-kepentingan.md). Data laporan sepenuhnya berasal dari database gabungan (dikelola ekosistem OpenSID) lewat `LaporanBencanaApiService` baru — **tanpa tabel baru di OpenKab**, mengikuti pola `DataSpasialApiService` yang sudah ada. Di luar lingkup slice ini: menangkap laporan (itu kapabilitas OpenSID/LayananDesa), mengubah status laporan dari `baru` ke `diverifikasi` (itu kapabilitas KelolaDesa/OpenSID), triase/penetapan status darurat oleh BPBD, taksiran kerugian, dan integrasi InAWARE/PetaBencana.id (itu kapabilitas OpenSID, bagian 5.2 kontrak). Kriteria penerimaan: hanya laporan berstatus `diverifikasi` yang tampil/memicu notifikasi di OpenKab; pengguna tanpa izin `laporan-bencana-read` tidak melihat menu maupun bisa mengakses URL langsung; saat database gabungan tidak tersedia, halaman menampilkan pesan yang jelas, bukan galat. Dependensi: kontrak bersama 04-kontrak-bersama-pelaporan-warga.md (skema field §2, hak akses §3, kontrak notifikasi §5.1) — payload dan mekanisme polling di kontrak itu diasumsikan sebagai dasar, bukan final sampai dikonfirmasi saat `/speckit.plan`."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Melihat daftar laporan bencana terverifikasi (Priority: P1)

Sebagai BPBD/Pusdalops-PB kabupaten, saya membuka menu Laporan Bencana di OpenKab dan melihat daftar laporan yang sudah diverifikasi oleh perangkat desa, terurut dari yang terbaru, sehingga saya punya satu tempat untuk memantau kejadian tanpa menunggu laporan manual/informal.

**Why this priority**: Ini inti slice — tanpa daftar yang bisa dilihat, tidak ada nilai sama sekali bagi BPBD; seluruh kemampuan lain (detail, notifikasi) bergantung pada daftar ini ada lebih dulu.

**Independent Test**: Dapat diuji dengan login sebagai user berizin `laporan-bencana-read`, membuka menu Laporan Bencana, dan memverifikasi hanya laporan berstatus `diverifikasi` yang tampil (laporan berstatus `baru` — belum diverifikasi desa — tidak tampil).

**Acceptance Scenarios**:

1. **Given** pengguna berizin `laporan-bencana-read`, **When** menu Laporan Bencana dibuka, **Then** daftar laporan berstatus `diverifikasi` tampil, terurut dari `diverifikasi_pada` terbaru.
2. **Given** ada laporan berstatus `baru` (belum diverifikasi desa) di database gabungan, **When** daftar dimuat, **Then** laporan tersebut **tidak** tampil di daftar.
3. **Given** daftar menampilkan satu laporan, **When** baris laporan dilihat, **Then** baris menampilkan ringkasan: jenis bencana, lokasi (desa/kecamatan), waktu kejadian, ringkasan korban agregat, dan status.
4. **Given** tidak ada laporan berstatus `diverifikasi` di kabupaten tersebut, **When** menu dibuka, **Then** halaman menampilkan keterangan "belum ada laporan" yang ramah, bukan daftar kosong tanpa penjelasan.

---

### User Story 2 - Notifikasi saat laporan baru terverifikasi (Priority: P1)

Sebagai BPBD/Pusdalops-PB kabupaten, saya menerima notifikasi in-app saat ada laporan bencana baru yang mencapai status `diverifikasi`, sehingga saya tidak harus membuka halaman daftar berulang-ulang untuk tahu ada kejadian baru.

**Why this priority**: Notifikasi adalah alasan utama kabupaten tidak lagi "terlambat tahu" (keluhan asal masalah, lihat 01-riset-sistem-dan-pemangku-kepentingan.md) — tanpa ini, fitur jadi pasif dan nilainya jauh berkurang meski datanya sudah benar.

**Independent Test**: Dapat diuji dengan memverifikasi satu laporan di sisi desa (disimulasikan lewat data uji berstatus berubah `baru` → `diverifikasi`), lalu memverifikasi notifikasi muncul di OpenKab dalam rentang waktu sesuai interval polling yang dikonfigurasi.

**Acceptance Scenarios**:

1. **Given** sebuah laporan berubah status menjadi `diverifikasi` di database gabungan, **When** job polling berikutnya berjalan, **Then** notifikasi in-app baru muncul untuk setiap user berizin `laporan-bencana-read`.
2. **Given** notifikasi sudah dibuat untuk satu laporan, **When** job polling berjalan lagi tanpa ada perubahan baru, **Then** **tidak ada** notifikasi duplikat untuk laporan yang sama.
3. **Given** pengguna mengeklik notifikasi, **When** diklik, **Then** pengguna diarahkan langsung ke halaman detail laporan terkait.
4. **Given** beberapa laporan terverifikasi dalam satu interval polling yang sama, **When** job berjalan, **Then** seluruh laporan baru tersebut menghasilkan notifikasi masing-masing (bukan hanya satu gabungan tanpa rincian).

---

### User Story 3 - Melihat detail satu laporan (Priority: P2)

Sebagai BPBD/Pusdalops-PB kabupaten, saya membuka satu laporan untuk melihat detail lengkap (identitas kejadian, dokumentasi, data korban, kerusakan tingkat desa) sesuai skema di kontrak bersama, sehingga saya punya cukup informasi untuk menilai kebutuhan lanjutan tanpa menelepon desa dulu.

**Why this priority**: Nilai tambah signifikan dibanding P1 (yang baru memberi ringkasan), tapi BPBD tetap bisa mulai bertindak dari ringkasan daftar saja — jadi detail adalah pendalaman, bukan penggerak inti.

**Independent Test**: Dapat diuji dengan membuka satu laporan dari daftar dan memverifikasi seluruh kelompok field di kontrak 04 §2 (identitas, dokumentasi, data korban, kerusakan desa) tampil sesuai nilai di database gabungan.

**Acceptance Scenarios**:

1. **Given** sebuah laporan berstatus `diverifikasi` dibuka, **When** halaman detail dimuat, **Then** seluruh field di kontrak 04 §2 yang terisi tampil, dikelompokkan sesuai kategori (identitas kejadian, dokumentasi, data korban, kerusakan tingkat desa).
2. **Given** laporan menyertakan foto/video, **When** detail dibuka, **Then** dokumentasi tampil dapat dilihat (foto) atau diputar (video) langsung di halaman.
3. **Given** suatu kelompok field tidak terisi (mis. kerusakan tingkat desa kosong), **When** detail dibuka, **Then** kelompok tersebut tampil dengan keterangan "belum diisi", bukan kosong tanpa label atau galat.
4. **Given** laporan menampilkan metadata lifecycle, **When** detail dibuka, **Then** `diverifikasi_oleh` dan `diverifikasi_pada` tampil sebagai bagian dari riwayat laporan.

---

### User Story 4 - Kontrol akses berbasis izin (Priority: P2)

Sebagai administrator OpenKab, saya memastikan hanya pengguna yang diberi izin `laporan-bencana-read` yang bisa melihat menu dan data Laporan Bencana, sehingga data kejadian/korban tidak terekspos ke peran yang tidak relevan.

**Why this priority**: Prasyarat tata kelola yang harus benar sejak rilis pertama (bukan sesuatu yang bisa ditambal belakangan tanpa risiko paparan data), tapi tidak menambah fungsi baru di luar yang sudah dites di US1–3.

**Independent Test**: Dapat diuji dengan login sebagai user tanpa izin `laporan-bencana-read` dan memverifikasi menu tidak tampil serta akses URL langsung ke halaman manapun di fitur ini ditolak.

**Acceptance Scenarios**:

1. **Given** pengguna tidak memiliki izin `laporan-bencana-read`, **When** pengguna login, **Then** menu Laporan Bencana tidak tampil di navigasi.
2. **Given** pengguna tidak memiliki izin tersebut, **When** pengguna mengakses URL halaman Laporan Bencana secara langsung, **Then** akses ditolak (mis. 403), bukan halaman kosong yang menyesatkan.
3. **Given** pengguna memiliki izin `laporan-bencana-read`, **When** login, **Then** menu dan seluruh halaman di fitur ini dapat diakses penuh (read-only — tidak ada aksi tulis di slice ini, lihat Assumptions).

---

### Edge Cases

- Database gabungan/API `LaporanBencanaApiService` tidak tersedia atau timeout → halaman menampilkan pesan "Data sementara tidak tersedia", kerangka halaman & navigasi tetap utuh, bukan halaman error/stack trace (pola sama dengan FR-016 di `2507-peta-gabungan-dashboard`).
- Laporan berubah status beberapa kali dalam satu interval polling (mis. desa mengoreksi lalu memverifikasi ulang) → hanya transisi terakhir ke `diverifikasi` yang memicu notifikasi, bukan satu notifikasi per perubahan.
- Laporan dari desa di luar kabupaten (jika database gabungan ternyata lintas-kabupaten — perlu dikonfirmasi saat `/speckit.plan`) → tidak tampil di OpenKab kabupaten yang salah.
- Volume laporan tinggi (banyak desa terdampak bersamaan, mis. kasus banjir Sumatra 2025/2026 di 00-statistik-bencana-dan-urgensi.md) → daftar tetap bisa dipakai (paginasi/pemuatan bertahap), tidak memuat seluruh laporan sekaligus tanpa batas.
- Field dokumentasi (foto/video) rusak/tidak bisa dimuat dari sumbernya → tampilkan placeholder "media tidak dapat dimuat", bukan menggagalkan seluruh halaman detail.
- Dua user BPBD membuka laporan yang sama bersamaan → keduanya bisa melihat tanpa konflik (read-only, tidak ada locking yang diperlukan di slice ini).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem MUST menyediakan `LaporanBencanaApiService` yang membaca laporan bencana dari database gabungan lewat API, mengikuti pola `DataSpasialApiService` yang sudah ada (02-desain-arsitektur-sistem.md §2) — **tanpa tabel baru di OpenKab**.
- **FR-002**: Halaman daftar Laporan Bencana MUST menampilkan hanya laporan berstatus `diverifikasi`; laporan berstatus `baru` MUST TIDAK tampil.
- **FR-003**: Setiap baris daftar MUST menampilkan jenis bencana, lokasi (desa/kecamatan), waktu kejadian, ringkasan korban agregat, dan status.
- **FR-004**: Halaman detail laporan MUST menampilkan seluruh kelompok field yang ditentukan di kontrak 04 §2 (identitas kejadian, dokumentasi, data korban, kerusakan tingkat desa) beserta metadata lifecycle (`diverifikasi_oleh`, `diverifikasi_pada`).
- **FR-005**: Sistem MUST menjalankan job terjadwal (scheduled job) yang memeriksa laporan berstatus `diverifikasi` secara berkala (interval default 1–5 menit, lihat kontrak 04 §5.1) dan membuat notifikasi in-app untuk setiap laporan yang baru mencapai status tersebut sejak pemeriksaan sebelumnya.
- **FR-006**: Notifikasi MUST TIDAK dibuat duplikat untuk laporan yang sama di pemeriksaan job berikutnya.
- **FR-007**: Mengeklik notifikasi MUST mengarahkan pengguna langsung ke halaman detail laporan terkait.
- **FR-008**: Akses ke menu dan seluruh halaman fitur ini MUST dibatasi oleh permission baru `laporan-bencana-read` (pola `spatie/laravel-permission`, selaras `laporan-bencana-write`/`-read` yang sudah diusulkan di 02-desain-arsitektur-sistem.md §2); pengguna tanpa izin MUST TIDAK melihat menu dan MUST ditolak saat mengakses URL langsung.
- **FR-009**: Fitur ini MUST bersifat **read-only** — tidak ada aksi mengubah status laporan (`diteruskan`/`ditindaklanjuti`/dll.) di slice ini; `laporan-bencana-write` disiapkan namanya tapi **belum dipakai**.
- **FR-010**: Ketika `LaporanBencanaApiService` tidak dapat menjangkau database gabungan (timeout/tidak tersedia), halaman MUST menampilkan pesan "Data sementara tidak tersedia" dan MUST NOT menampilkan halaman error/stack trace.
- **FR-011**: Daftar laporan MUST mendukung paginasi/pemuatan bertahap agar tetap terpakai saat volume laporan tinggi (banyak desa terdampak bersamaan).
- **FR-012**: Penangkapan laporan (capture), transisi status `baru` → `diverifikasi`, triase BPBD, taksiran kerugian, dan integrasi InAWARE/PetaBencana.id MUST TIDAK termasuk dalam slice ini (lihat kontrak 04 bagian 7 "Non-tujuan").

### Key Entities *(include if feature involves data)*

- **Laporan Bencana (representasi baca di OpenKab)**: Hasil baca dari database gabungan lewat `LaporanBencanaApiService`; field mengikuti kontrak 04 §2 — identitas kejadian, dokumentasi, data korban, kerusakan tingkat desa, metadata lifecycle (`status`, `pelapor_id`, `diverifikasi_oleh`, `diverifikasi_pada`). OpenKab tidak menyimpan salinan lokal.
- **Notifikasi**: Entitas Laravel Notification (channel database) per laporan yang baru mencapai `diverifikasi`; menyimpan referensi `id_laporan` dan tautan ke halaman detail. Dibuat oleh job polling (FR-005), bukan oleh user.
- **Permission**: `laporan-bencana-read` (dipakai di slice ini) dan `laporan-bencana-write` (nama disiapkan, belum dipakai) — menentukan siapa melihat menu/halaman fitur ini.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% laporan berstatus `diverifikasi` di database gabungan tampil di daftar OpenKab dalam satu interval polling (≤5 menit) sejak status berubah; 0% laporan berstatus `baru` tampil di daftar.
- **SC-002**: 100% transisi laporan ke status `diverifikasi` menghasilkan tepat satu notifikasi in-app per user berizin `laporan-bencana-read`; 0% notifikasi duplikat untuk laporan yang sama pada pemeriksaan job berikutnya.
- **SC-003**: 100% pengguna tanpa izin `laporan-bencana-read` tidak dapat melihat menu maupun mengakses halaman fitur ini lewat URL langsung, pada seluruh skenario pengujian akses.
- **SC-004**: Saat database gabungan tidak tersedia disimulasikan, 100% kunjungan ke fitur ini menampilkan pesan "Data sementara tidak tersedia" dengan kerangka halaman utuh; 0% kunjungan menampilkan halaman error.
- **SC-005**: Dengan dataset uji 100+ laporan (mensimulasikan skenario banjir multi-desa seperti di 00-statistik-bencana-dan-urgensi.md), daftar tetap dapat dimuat dan digunakan tanpa timeout atau pembekuan halaman.
- **SC-006**: Seluruh kriteria penerimaan user story 1–4 dipenuhi dan direview sebelum dinyatakan selesai.

## Assumptions

- Kontrak bersama [04-kontrak-bersama-pelaporan-warga.md](../../docs/info-bencana/04-kontrak-bersama-pelaporan-warga.md) adalah rujukan skema field, status, hak akses, dan kontrak notifikasi — **bukan final**: payload §5.1 dan interval polling 1–5 menit adalah *default yang diusulkan*, dikonfirmasi ulang saat `/speckit.plan` begitu `LaporanBencanaApiService`/endpoint sisi database gabungan benar-benar tersedia untuk diuji.
- Database gabungan, skema "Laporan Bencana", dan proses capture+verifikasi (`baru` → `diverifikasi`) dibangun oleh ekosistem OpenSID (repo terpisah) — slice ini **hanya mengonsumsi**, tidak mendefinisikan ulang kontraknya (pola sama seperti KAB-01/API-04 di `2507-peta-gabungan-dashboard`).
- Siapa persisnya pemegang `laporan-bencana-read` di luar BPBD/Pusdalops-PB (mis. Dinsos, Dinkes — anggota Posko PDB) **belum diputuskan** — itu keputusan penetapan role per kabupaten (konfigurasi), bukan hard-code di fitur ini (lihat kontrak 04 §3).
- Mekanisme notifikasi memakai Laravel Notification dengan channel `database` (in-app) — channel lain (email/WhatsApp/SMS) **tidak** termasuk slice ini; channel apa yang realistis untuk Pusdalops-PB masih pertanyaan terbuka dari riset (01-riset-sistem-dan-pemangku-kepentingan.md §8 poin 3).
- Dukungan multi-kabupaten/lintas-kabupaten pada satu database gabungan **belum dikonfirmasi** — diasumsikan satu database gabungan = satu kabupaten (konsisten dengan 02-desain-arsitektur-sistem.md §1), jadi isolasi data antar kabupaten otomatis mengikuti lingkup database gabungan yang diakses.
- Pengujian kinerja (SC-005) memakai dataset uji sintetis; angka pasti volume laporan realistis per insiden besar perlu divalidasi lebih lanjut terhadap data historis (00-statistik-bencana-dan-urgensi.md).
