# Desain Arsitektur Sistem: Alur Informasi Bencana

**Tanggal**: 2026-12-27
**Status**: Draft desain awal (pra-spec) — hasil diskusi pendekatan tingkat tinggi
**Konteks**: Lanjutan dari riset pemangku kepentingan ([01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md)). Dokumen ini fokus pada **bagaimana** sistem-sistem yang ada/direncanakan bisa saling terhubung untuk mendukung alur informasi bencana, bukan riset pemangku kepentingan itu sendiri.

**Diagram**: [Arsitektur Sistem & Integrasi: Alur Informasi Bencana](https://claude.ai/artifact/4cc6FDC5VzVufUcbH5Vhmk) — skema arsitektur internal (bagian 1–3) dan opsi integrasi sistem eksternal (bagian 6).

![Arsitektur Sistem & Integrasi: Alur Informasi Bencana](images/arsitektur-sistem-integrasi.png)

## 1. Lanskap sistem

Topologi yang jadi dasar desain ini (dikonfirmasi langsung oleh pemilik produk, bukan hasil riset eksternal):

| Level | Sistem | Peran |
|---|---|---|
| Desa | **OpenSID** | Aplikasi web desa (sudah ada) — bisa dipakai untuk administrasi **maupun** pelaporan warga langsung; warga tidak harus lewat LayananDesa |
| Desa | **LayananDesa** (mobile) | Aplikasi untuk **warga** — termasuk pelaporan kejadian |
| Desa | **KelolaDesa** (mobile) | Aplikasi untuk **perangkat desa** — verifikasi & konsolidasi laporan |
| Desa → semua di atas | **database gabungan** | Database multi-tenant bersama, dibaca/ditulis oleh OpenSID + LayananDesa + KelolaDesa — **lingkupnya tergantung model deployment, bukan selalu satu instance per kabupaten** (lihat catatan di bawah dan bagian 7) |
| Kecamatan | **OpenDK** | Membaca dari database gabungan (lewat API) |
| Kabupaten (Pemda) | **OpenKab** | Membaca dari database gabungan (lewat API) |

**Catatan penting — dikoreksi** (lihat Clarifications di `specs/2508-pelaporan-warga-tanggap-darurat/spec.md`, sesi 2026-12-31): asumsi awal dokumen ini adalah "database gabungan = instance per kabupaten, jadi lingkup OpenKab otomatis sama dengan lingkup database gabungan" — ini **hanya benar untuk deployment di server Diskominfo**. Di server **OpenDesa SiapPakai**, satu instance database gabungan dapat melayani desa-desa tenant **lintas kabupaten/kota sekaligus**. Implikasi: isolasi data per kabupaten **tidak** bisa diasumsikan otomatis dari lingkup database gabungan — setiap pemanggil (OpenKab, OpenDK) **wajib memfilter eksplisit** berdasarkan `kabupaten_id` di setiap panggilan API (lihat FR-013 di spec 2508 untuk contoh konkret OpenKab). Bagian 7 di bawah membedakan skenario deployment dari sisi lain (SiapPakai vs. self-hosted); koreksi ini spesifik soal *lingkup tenant di dalam* skenario SiapPakai itu sendiri.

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
| Lingkup tenant database gabungan | **Tergantung model deployment** (bukan selalu 1:1 — **dikoreksi**, lihat catatan bagian 1): 1:1 per kabupaten di server Diskominfo, tapi bisa lintas kabupaten/kota di server OpenDesa SiapPakai | Isolasi data per kabupaten **wajib** difilter eksplisit (`kabupaten_id`) di setiap panggilan API — **tidak** bisa diasumsikan otomatis dari lingkup database gabungan; permission di OpenKab tetap cukup per-role, tapi query ke database gabungan sendiri tetap perlu filter per-tenant |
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
- Spesifikasi API kontrak (request/response shape) untuk `LaporanBencanaApiService` — menunggu skema di database gabungan disepakati oleh pemilik repo tersebut.

Strategi integrasi dengan sistem eksternal (termasuk jalur citizen-sourced seperti PetaBencana.id) kini dibahas di bagian 6.

## 6. Strategi integrasi dengan sistem eksternal

Per pemangku kepentingan/level, ini pemetaan target integrasi berdasarkan riset lanjutan (bukan lagi "sistem apa yang ada", tapi "apakah ada jalur integrasi yang bisa dipakai"):

| Level | Target integrasi | Status akses |
|---|---|---|
| Desa (OpenSID/KelolaDesa/LayananDesa) | PetaBencana.id (Open API + Authenticated API) | **Dokumentasi API publik ada** (`docs.petabencana.id`), proses onboarding pemda/desa belum terkonfirmasi |
| Desa (OpenSID/KelolaDesa/LayananDesa) | MAGMA Indonesia ("Lapor Bencana"), InfoBMKG (crowdsourcing) | Tidak ada API/dokumentasi developer publik ditemukan — perlu pendekatan institusional ke BNPB/BMKG |
| Koramil/Polsek | Binmas Online Sistem (BOS, Polri, nasional); sistem Babinsa lokal (mis. Si-Gasim Kowil Purworejo) | Fragmentasi tinggi, tidak ada API publik — bukan target integrasi teknis jangka pendek |
| Kecamatan (OpenDK) | Aplikasi PATEN & turunannya | Dicek khusus — seluruhnya berfokus layanan administratif (KTP, izin usaha, surat-menyurat), **tidak ada modul kebencanaan** |
| Kabupaten (OpenKab) | InAWARE (BNPB/PDC) | Permintaan akses manual lewat `inaware.bnpb.go.id` ("Permintaan Akses"); BPBD kabupaten/kota sudah jadi basis pengguna terkonfirmasi |
| Kabupaten (OpenKab) | DIBI (BNPB) | Hanya API katalog **read-only** (CKAN, `data.bnpb.go.id/api/3/action/`) — tidak ada bukti jalur pemda menulis data otomatis |

### 6.1 Opsi jalur desa → InAWARE: langsung vs. lewat PetaBencana.id

Permintaan spesifik: mengevaluasi apakah OpenSID/KelolaDesa/LayananDesa bisa **mendorong laporan langsung ke InAWARE**, bukan hanya ke database gabungan. Ditemukan dua kemungkinan jalur, dengan karakteristik berbeda:

**Opsi A — Push langsung ke InAWARE**
- InAWARE adalah versi kustom platform DisasterAWARE milik PDC (Pacific Disaster Center). Studi kasus PDC menyebut pengguna *"dapat mengunggah data dan membagikan produk situational awareness"* — mengindikasikan ada jalur unggah data, tapi **bukan dokumentasi API publik/self-service**.
- PDC juga diketahui menerima feed data dari mitra pihak ketiga (mis. kamera lalu lintas dari Vizzion, data satelit kebakaran dari NASA) lewat API — membuktikan platform DisasterAWARE **secara teknis bisa** menerima data dari luar, tapi ini lewat **kemitraan resmi**, bukan API terbuka untuk umum.
- Ada produk komersial bernama "DisasterAWARE API" (REST API, webhook, event stream) dipasarkan di situs terpisah (`explore.disasteraware.com`) — belum terkonfirmasi apakah ini tersedia/berlaku untuk deployment InAWARE Indonesia yang dipakai BNPB/BPBD.
- **Kesimpulan**: push langsung ke InAWARE kemungkinan **bisa secara teknis**, tapi jalurnya adalah **negosiasi kemitraan institusional dengan PDC/BNPB**, bukan proses integrasi self-service. Ini sejalan dengan proses "Permintaan Akses" yang ditemukan sebelumnya — kemungkinan besar untuk akses lihat/baca (BPBD), belum tentu mencakup hak menulis data dari sistem pihak ketiga seperti OpenSID.

**Opsi B — Lewat PetaBencana.id (jalur yang sudah terbukti)**
- PetaBencana.id **sudah terbukti** mengalirkan data ke InAWARE secara operasional (temuan riset bagian 6 di dokumen 01) — ini bukan hipotesis, melainkan pipeline yang sudah berjalan.
- PetaBencana.id punya dokumentasi API publik (Open API + Authenticated API) yang jauh lebih matang dibanding InAWARE/DisasterAWARE dari sisi developer experience.
- Konsekuensi: laporan desa yang dikirim lewat jalur ini akan tercampur dengan format/skema pelaporan umum PetaBencana.id (umumnya berbasis titik lokasi + jenis bencana, condong ke banjir), dan **tidak otomatis bisa ditandai sebagai "laporan terverifikasi perangkat desa"** kecuali PetaBencana.id punya mekanisme untuk itu (perlu dikonfirmasi langsung ke Yayasan Peta Bencana).

**Rekomendasi**: kejar **kedua jalur secara paralel, bukan pilih salah satu**:
1. Jangka pendek — hubungi **Yayasan Peta Bencana** untuk mengonfirmasi detail Authenticated API dan kemungkinan menandai data asal OpenSID-ekosistem sebagai sumber terverifikasi. Ini jalur dengan risiko teknis paling rendah karena dokumentasinya publik dan pipeline ke InAWARE sudah terbukti.
2. Jangka menengah — ajukan **permintaan akses formal ke BNPB** (`inaware.bnpb.go.id`) sekaligus menanyakan langsung apakah ada jalur bagi sistem pemda/desa pihak ketiga untuk mengirim data terverifikasi ke InAWARE (bukan hanya melihat dashboard). Ini jalur dengan nilai lebih tinggi dalam jangka panjang (kontrol penuh atas skema data terverifikasi desa) tapi butuh waktu negosiasi institusional.
3. Keduanya **tidak menggantikan** desain `LaporanBencanaApiService` di bagian 2 — database gabungan tetap sumber kebenaran utama; integrasi ke PetaBencana.id/InAWARE bersifat **penerusan (forwarding) data terverifikasi ke luar**, bukan pengganti alur internal.

### 6.2 Implikasi untuk kecamatan (OpenDK)

Karena tidak ditemukan aplikasi kecamatan yang relevan untuk diintegrasikan (PATEN dkk. murni administratif), OpenDK kemungkinan besar **jadi sistem digital pertama** di level kecamatan untuk kebutuhan informasi bencana — bukan integrator ke sistem lain. Ini konsisten dengan celah yang sudah ditandai di diagram riset bagian 01 (dashed "ghost box" di lajur kecamatan).

### 6.3 Implikasi untuk Koramil/Polsek

Karena tidak ada sistem terpadu/API publik, jalur Koramil/Polsek dalam alur informasi bencana (riset bagian 3 & 5: "jalur informal, lebih cepat") **tetap manual/informal untuk saat ini** — tidak direkomendasikan sebagai target integrasi teknis di v1. Jika diperlukan ke depan, pendekatannya institusional (hubungi Polri terkait BOS, TNI terkait rencana modernisasi pelaporan Babinsa), bukan pembangunan integrasi API.

## 7. Skenario deployment: SiapPakai (multi-tenant) vs. OpenSID Premium (self-hosted)

Seluruh desain di bagian 1–6 di atas mengasumsikan OpenSID berjalan di **platform SiapPakai** (hosting multi-tenant) — platform inilah yang menyediakan database gabungan bersama per kabupaten, dan database gabungan itulah yang jadi prasyarat integrasi dengan OpenDK maupun OpenKab. Ini perlu dibedakan secara eksplisit dari skenario kedua: pengguna **OpenSID Premium** yang **self-hosted** — desa menjalankan instalasi OpenSID sendiri, di luar platform SiapPakai.

**Diagram**: [OpenSID Premium (Self-Hosted): Integrasi Terbatas lewat InAWARE](https://claude.ai/artifact/M8BRuPzXdT5SBCxSNuVC2q) — skema kontras dengan diagram arsitektur bagian 1–6.

![OpenSID Premium (Self-Hosted): Integrasi Terbatas lewat InAWARE](images/opensid-premium-self-hosted.png)

| Aspek | SiapPakai (multi-tenant) | OpenSID Premium (self-hosted) |
|---|---|---|
| Hosting | Platform multi-tenant SiapPakai | Instalasi mandiri per desa |
| database gabungan | Ada — dibagi antar desa di kabupaten yang sama; **bisa juga melayani desa lintas kabupaten/kota sekaligus** tergantung server (Diskominfo: 1:1 per kabupaten; OpenDesa SiapPakai: bisa lintas kabupaten — lihat koreksi di bagian 1) | **Tidak ada** — tiap instalasi berdiri sendiri |
| Aplikasi pelaporan warga | OpenSID + LayananDesa + KelolaDesa (semua terhubung ke database gabungan) | **Sama** — OpenSID Premium + LayananDesa + KelolaDesa semua tetap berfungsi penuh, tapi menunjuk ke **database OpenSID standalone** (satu per desa), bukan database gabungan |
| Integrasi kecamatan (OpenDK) | Ada — baca langsung lewat API dari database gabungan (bagian 1–2) | **Tidak ada** — OpenDK juga bergantung pada database gabungan yang sama, yang tidak tersedia di mode ini |
| Integrasi kabupaten (OpenKab) | Langsung — lewat `LaporanBencanaApiService` (bagian 2) | **Tidak langsung** — hanya lewat InAWARE (jalur yang sama dengan Opsi A/B di bagian 6.1); BPBD melihat laporan lewat akses InAWARE mereka sendiri, **bukan** lewat aplikasi OpenKab |

**Implikasi penting**:

1. Untuk desa self-hosted, **ketiga aplikasi pelaporan warga tetap berfungsi penuh** — OpenSID Premium, LayananDesa, maupun KelolaDesa. Bedanya hanya database tujuan: ketiganya menunjuk ke **database OpenSID standalone** milik desa tersebut (satu instalasi, satu database, berdiri sendiri), bukan ke database gabungan bersama. Warga/perangkat desa tidak kehilangan aplikasi apa pun dibanding skenario SiapPakai.
2. Karena database-nya standalone (bukan database gabungan bersama per kabupaten), **OpenDK maupun OpenKab tidak bisa membaca database ini lewat API** — bukan karena aplikasinya hilang, melainkan karena prasyarat integrasinya (database gabungan yang dibagi) tidak terpenuhi di mode ini.
3. Jalur ke kabupaten memakai mekanisme yang **sama persis** dengan Opsi A/B di bagian 6.1 (lewat PetaBencana.id atau push langsung ke InAWARE) — bedanya, untuk self-hosted ini **bukan jalur pelengkap**, melainkan **satu-satunya** jalur ke kabupaten (tidak ada jalur database-gabungan sebagai cadangan).
4. **OpenKab (aplikasinya) tidak menerima laporan desa self-hosted secara langsung** — BPBD harus mengecek lewat akses InAWARE mereka yang terpisah. Ini berarti ada dua "kelas" pengalaman BPBD tergantung asal laporan: data dari desa SiapPakai muncul di OpenKab, data dari desa self-hosted hanya muncul di InAWARE. Ini **keterbatasan yang disadari**, bukan bug — perlu didokumentasikan dengan jelas ke pengguna BPBD.
5. Kecamatan (OpenDK) **tidak mendapat apa pun** dari desa self-hosted — tidak ada jalur pengganti yang dipetakan untuk level ini.

## Sumber

- [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md) — riset pemangku kepentingan & sistem eksisting yang mendasari dokumen ini.
- `AGENTS.md` (root repo) — pola arsitektur "API Satu Data" & aturan migrasi database OpenKab.
- `specs/2503-dataspasial-integration/`, `specs/2504-pengelola-skema-editor/`, `specs/2505-penerbitan-adopsi-skema/`, `specs/2507-peta-gabungan-dashboard/` — preseden pola arsitektur yang direkomendasikan di bagian 2.
- Topologi sistem (OpenSID/LayananDesa/KelolaDesa/database gabungan/OpenDK/OpenKab) dan jawaban di bagian 3 — dikonfirmasi langsung dalam diskusi, bukan hasil riset dokumen/web.
- [# Open API — docs.petabencana.id](https://docs.petabencana.id/routes), [# API Terauntentikasi](https://docs.petabencana.id/authenticated-api), [# Pengantar](https://docs.petabencana.id/) — dokumentasi API publik PetaBencana.id.
- [petabencana-docs (GitHub)](https://github.com/urbanriskmap/petabencana-docs)
- [InAWARE system boosts disaster risk reduction in Indonesia — PDC](https://www.pdc.org/?p=4125), [Disaster managers in Indonesia turn training into action — PDC](https://www.pdc.org/disaster-managers-in-indonesia-turn-training-into-action/), [Indonesia's BNPB drafts standard operating procedures for InAWARE — PDC](https://www.pdc.org/?p=4067), [Case Study: InAWARE in Indonesia — PDC](https://www.pdc.org/inaware-program-case-study/)
- [Natural Disaster API — Real-Time Alerts & Historical Data (DisasterAWARE, komersial)](https://explore.disasteraware.com/natural-disaster-api/), [Government & Humanitarian Disaster Intelligence APIs](https://www.disasteraware.com/solutions/government-humanitarian)
- [Vizzion: Vizzion provides PDC with traffic cameras](http://www.vizzion.com/pdc.html)
- [Satu Data Bencana Indonesia (BNPB) — apis.io](https://apis.io/providers/data-bnpb-go-id/)
- [Perka BNPB No. 7/2012 tentang Pengelolaan Data dan Informasi](https://infolaras.bpbd.garutkab.go.id/wp-content/uploads/2022/03/perka-no-7-tahun-2012-tentang-pengelolaan-data-dan-informasi-2109.pdf)
- [Diluncurkan, Aplikasi Binmas Online Sistem Dipakai Untuk Pemolisian Prediktif — RMOL](https://rmol.id/read/2021/05/05/486791/diluncurkan-aplikasi-binmas-online-sistem-dipakai-untuk-pemolisian-prediktif)
- [Panggil Cepat Babinsa Lewat Si-Gasim Kowil — jatengprov.go.id](https://jatengprov.go.id/?p=68151)
- [Model Pengembangan Pelayanan Administrasi Terpadu Kecamatan (PATEN) Berbasis Governansi Digital Berkelanjutan](https://jurnal.unmer.ac.id/index.php/jpkm/article/view/5149)
