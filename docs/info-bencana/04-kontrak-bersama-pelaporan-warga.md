# Kontrak Bersama: Komponen 1 — Pelaporan Warga Langsung (Tahap Tanggap Darurat)

**Tanggal**: 2026-12-28
**Status**: Draft kontrak bersama — siap jadi rujukan `/speckit.specify` di OpenKab, dan rujukan desain di OpenSID/LayananDesa/KelolaDesa/OpenDK
**Konteks**: Dokumen ini **bukan** riset baru — ia menyintesis keputusan-keputusan dari [00](00-statistik-bencana-dan-urgensi.md)–[03](03-kebutuhan-data-pemangku-kepentingan-dan-sistem.md) menjadi satu kontrak implementasi yang stabil, dibatasi khusus untuk **Komponen 1**: pelaporan warga langsung di tahap tanggap darurat, termasuk penerusan ke PetaBencana.id/BencanaBot (bagian 5.2). Komponen-komponen berikutnya (verifikasi/triase BPBD, push langsung ke InAWARE, dll.) akan punya kontrak sendiri yang mewarisi dokumen ini.

## 0. Kenapa dokumen ini ada

Fitur ini membentang lima aplikasi/repo berbeda — **OpenSID**, **LayananDesa**, **KelolaDesa**, **OpenDK**, **OpenKab** — kemungkinan dikerjakan tidak oleh satu tim yang sama. Hanya OpenKab yang punya alur `/speckit.specify` siap pakai (lihat `AGENTS.md`). Supaya kelima aplikasi tidak menyimpang mendefinisikan field, status, atau kontrak notifikasi masing-masing secara independen, dokumen ini jadi **satu sumber kebenaran** yang dirujuk oleh spec tiap aplikasi — termasuk spec OpenKab yang akan ditulis lewat Speckit.

Dokumen ini **bukan** kontrak API final (format request/response detail disusun di tahap `/speckit.plan`/`contracts/` masing-masing repo) — ia mengunci *apa* yang disepakati bersama: skop, skema field, status, dan kontrak notifikasi.

## 1. Definisi & batas Komponen 1

**Termasuk**: menangkap laporan warga saat kejadian, memverifikasinya di tingkat desa, dan membuatnya terlihat (plus notifikasi) di kecamatan dan kabupaten.

**Tidak termasuk** (lihat bagian 7 "Non-tujuan"): triase/penetapan status darurat oleh BPBD, penyusunan KIB resmi, taksiran kerugian, Form KB/Jitupasna, push langsung ke InAWARE (Opsi A, lihat bagian 5.2), integrasi ke DIBI, konfigurasi per-Perbup. **Penerusan ke PetaBencana.id/BencanaBot justru termasuk** (bagian 5.2) — ini koreksi dari draft sebelumnya, lihat catatan di bagian "Kapabilitas per aplikasi".

**Tahap siklus bencana**: seluruhnya **(b) saat tanggap darurat** (rujuk [1.0](03-kebutuhan-data-pemangku-kepentingan-dan-sistem.md)), spesifiknya sub-kegiatan *pengkajian cepat awal* dan *perlindungan kelompok rentan* (Pasal 48–56 UU 24/2007) — bukan prabencana maupun pascabencana.

### Kapabilitas per aplikasi

| Aplikasi | Kapabilitas di Komponen 1 | Catatan |
|---|---|---|
| **OpenSID** | Menangkap laporan (warga langsung atau operator desa atas nama warga — lihat [01](01-riset-sistem-dan-pemangku-kepentingan.md), warga tidak wajib lewat LayananDesa) **+ meneruskan laporan terverifikasi ke PetaBencana.id/BencanaBot** (dan, jangka menengah, InAWARE) | Capture menulis ke **database gabungan** (02 §1); penerusan eksternal dijelaskan di bagian 5.2 — **bukan** "push ke LayananDesa/KelolaDesa", yang melihat data lewat storage bersama (lihat baris berikutnya) |
| **LayananDesa** | Mencerminkan form capture yang sama, permukaan warga (mobile) | Field identik dengan OpenSID (bagian 2) — satu skema, dua antarmuka, sama-sama menulis ke database gabungan (bukan sinkronisasi terpisah) |
| **OpenSID** & **KelolaDesa** | Melihat & mengelola laporan masuk (verifikasi, lengkapi data korban/kerusakan) | "Mengelola" di komponen ini **terbatas pada transisi `baru` → `diverifikasi`** (bagian 4) — bukan triase BPBD |
| **OpenDK** | Melihat laporan (read-only) + menerima notifikasi untuk pemangku kepentingan kecamatan | Baca lewat API dari database gabungan, pola sama dengan OpenKab (02 §6.2) — OpenDK kemungkinan jadi sistem digital pertama di level kecamatan |
| **OpenKab** | Melihat laporan (read-only di Komponen 1) + menerima notifikasi untuk pemangku kepentingan kabupaten | Lewat `LaporanBencanaApiService` baru (pola sama `DataSpasialApiService`, lihat 02 §2) — **tanpa tabel baru di OpenKab** |

> **Koreksi dari draft sebelumnya**: "OpenSID menangkap lalu push ke aplikasi pelaporan warga" **bukan** berarti push ke LayananDesa/KelolaDesa (itu berbagi database gabungan langsung, tidak perlu push — lihat 02 §1) — yang dimaksud adalah **penerusan ke platform pelaporan warga eksternal**: **PetaBencana.id/BencanaBot**, dan secara jangka menengah **InAWARE**. Ini bukan ide baru — sudah dipetakan sebagai Opsi A/B di [02 §6.1](02-desain-arsitektur-sistem.md), sekarang dikunci sebagai bagian dari Komponen 1 (bagian 5.2 di bawah).

## 2. Skema field (trimmed dari 03 §5, khusus status `baru` dan `diverifikasi`)

| Kelompok field | Contoh field | Diisi oleh | Status minimum |
|---|---|---|---|
| **Identitas kejadian** | `jenis_bencana_kode` (13 kode BNPB — lihat [2.2](03-kebutuhan-data-pemangku-kepentingan-dan-sistem.md)), tanggal/waktu kejadian, lokasi (desa/kecamatan otomatis dari akun), koordinat, deskripsi, kronologis, penyebab | Warga (dasar) → dilengkapi operator desa | `baru` |
| **Dokumentasi** | foto/video | Warga / operator desa | `baru` |
| **Data korban** | meninggal/hilang/luka berat/luka ringan/mengungsi/terdampak × usia × jenis kelamin, + kelompok rentan (bayi/balita/lansia/ibu hamil/disabilitas) | Operator desa (verifikasi) | `diverifikasi` |
| **Kerusakan tingkat desa** | rumah (RB/RS/RR/terendam), fasilitas desa, kondisi akses jalan/jembatan desa | Operator desa (verifikasi) | `diverifikasi` |
| **Metadata lifecycle** | `status` (`baru`/`diverifikasi` — lihat bagian 4), `pelapor_id`, `diverifikasi_oleh`, `diverifikasi_pada`, riwayat perubahan status | Sistem (otomatis) | Semua status |

**Taksonomi jenis & tingkat keparahan — diputuskan untuk Komponen 1**: pakai **13 kode jenis bencana BNPB** yang sudah ada (rujuk 2.2), bukan taksonomi baru. **Tidak ada** field "tingkat keparahan" terpisah di komponen ini — keparahan tersirat dari angka korban/kerusakan; kategorisasi eksplisit (siaga/tanggap darurat/dll.) adalah keputusan BPBD di komponen berikutnya, bukan di capture warga.

**Di luar skema ini** (lihat 03 §5 untuk field lengkap, dan bagian 7 di bawah): kebutuhan mendesak tahap TRC, taksiran kerugian Rp, status & rekomendasi darurat, sumber daya & bantuan, Dana Desa — semua butuh status `diteruskan`/`ditindaklanjuti` ke atas, di luar skop Komponen 1.

## 2a. Prinsip desain skema untuk ekstensi mulus

Bagian 2 di atas sengaja berhenti di level *kelompok field*, bukan DDL — tabel sebenarnya didefinisikan di **database gabungan**, bukan di OpenKab, jadi detail kolom (tipe, index) adalah keputusan tim yang memegang database gabungan tersebut. Tapi supaya Komponen 2+ (triase BPBD, taksiran kerugian, sumber daya & bantuan) **tidak memaksa migrasi/`ALTER` besar** di atas data yang sudah dipakai Komponen 1, kontrak ini mengunci tiga prinsip struktural yang perlu diikuti sejak awal:

1. **Tabel inti tetap ramping — kelompok field lain jadi tabel anak (1-ke-banyak), bukan kolom flat.**
   Satu tabel inti `laporan_bencana` berisi **hanya**: identitas kejadian, `status`, dan metadata lifecycle (bagian 2). Kelompok lain masing-masing jadi tabel anak terpisah, keyed by `laporan_id`:

   | Tabel anak | Satu baris = | Kenapa bukan kolom flat |
   |---|---|---|
   | `laporan_bencana_korban` | satu kombinasi kategori korban × usia × jenis kelamin (+ flag kelompok rentan) | kombinasinya banyak dan tidak tetap jumlahnya — kolom flat berarti `ALTER TABLE` tiap kali ada kategori baru |
   | `laporan_bencana_kerusakan` | satu aset (rumah / fasilitas desa / akses jalan) + kondisinya | jumlah aset per laporan bervariasi, bukan satu-ke-satu |

   Dengan pola ini, Komponen 2+ menambah tabel anak baru (`laporan_bencana_taksiran_kerugian`, `laporan_bencana_bantuan`, dll.) **tanpa menyentuh** `laporan_bencana` atau tabel anak yang sudah ada — konsisten dengan prinsip migrasi aditif yang sudah jadi aturan di `AGENTS.md` ("hanya tabel baru yang belum ada"), diterapkan di level desain field, bukan cuma di level migrasi OpenKab.

2. **Definisikan `status` sebagai enum penuh lima nilai sekarang, walau Komponen 1 cuma memakai dua.**
   `baru, diverifikasi, diteruskan, ditindaklanjuti, selesai` — semuanya didefinisikan di skema sejak awal (bagian 4 hanya membatasi *yang dipakai*, bukan *yang didefinisikan*). Menambah nilai enum setelah data produksi ada jauh lebih mahal daripada mendefinisikannya kosong di awal.

3. **Riwayat perubahan status jadi tabel log terpisah (append-only), bukan satu kolom "riwayat" di tabel inti.**
   `laporan_bencana_status_log` (`laporan_id`, `status_lama`, `status_baru`, `oleh`, `pada`). Komponen BPBD akan butuh audit trail status penuh untuk triase — tabel log yang sudah ada sejak Komponen 1 berarti tidak perlu migrasi data historis saat komponen itu dibangun.

**Satu hal yang sengaja *tidak* direkomendasikan**: kolom `JSON`/`data_tambahan` sebagai tempat sampah untuk "field yang belum kepikiran". Ini kelihatan seperti cara mudah untuk "future-proof", tapi menyembunyikan skema di dalam blob tidak bisa diindex/divalidasi, dan field 03 §5 yang belum masuk Komponen 1 (taksiran kerugian, sumber daya & bantuan) sudah cukup jelas bentuknya untuk langsung jadi tabel anak biasa saat komponennya datang — bukan dipaksa masuk JSON lebih dulu.

**Catatan tanggung jawab**: tiga prinsip di atas adalah permintaan desain ke tim yang memegang database gabungan (kemungkinan tim OpenSID), bukan sesuatu yang bisa dipaksakan dari sisi OpenKab — OpenKab hanya membaca lewat `LaporanBencanaApiService` (bagian 1) dan tidak punya migrasi sendiri untuk data ini.

## 3. Hak akses

Ikuti pola `spatie/laravel-permission` yang sudah ada di OpenKab (02 §2):

- **OpenKab**: permission `laporan-bencana-read` (baca) untuk Komponen 1; `laporan-bencana-write` disiapkan namanya sekarang tapi **belum dipakai** sampai komponen BPBD (triase) ada.
- **Siapa pemegang `laporan-bencana-read`**: minimal BPBD/Pusdalops-PB. Perluasan ke OPD lain (Dinsos, Dinkes, dll. — anggota Posko PDB, 01 §4) **sengaja tidak di-hardcode** di kontrak ini — itu keputusan penetapan role per kabupaten (konfigurasi, bukan kode), supaya tidak terikat ke satu Perbup yang mungkin beda antar kabupaten sasaran (03 gap #6).
- **OpenDK**: analognya di level kecamatan — siapa persisnya (Camat vs Kasi Trantib) masih pertanyaan terbuka dari riset (01 §8 poin 9); kontrak ini hanya mewajibkan *ada* mekanisme permission yang setara, bukan menetapkan siapa pemegangnya.

## 4. Status sub-lifecycle (khusus Komponen 1)

Hanya dua status yang relevan di komponen ini — **bukan** lifecycle penuh `baru → diverifikasi → diteruskan → ditindaklanjuti → selesai` yang diusulkan di [02 §4.1](02-desain-arsitektur-sistem.md) (itu lifecycle penuh untuk seluruh fitur, dua status terakhirnya milik komponen BPBD):

| Status | Dipicu oleh | Siapa boleh mengubah |
|---|---|---|
| `baru` | Warga submit (lewat OpenSID atau LayananDesa) | — (status awal otomatis) |
| `diverifikasi` | Operator desa/Kepala Desa/Sekdes mengonfirmasi laporan valid & melengkapi data korban/kerusakan | OpenSID atau KelolaDesa, oleh akun bertanda operator desa |

**Pertanyaan terbuka yang diwarisi, belum dijawab di sini** (jangan diasumsikan saat `/speckit.specify` — putuskan eksplisit saat itu): apakah warga bisa melihat status laporannya sendiri di LayananDesa (transparansi — salah satu keluhan asal masalah, 01 Ringkasan). Kontrak ini tidak melarang maupun mewajibkannya.

## 5. Kontrak notifikasi internal & penerusan eksternal

### 5.1 Notifikasi internal — OpenDK & OpenKab

**Pemicu notifikasi — diusulkan**: notifikasi ke kecamatan (OpenDK) dan kabupaten (OpenKab) dikirim saat laporan mencapai status **`diverifikasi`**, bukan saat `baru`. Alasan: mencerminkan pola yang sudah ada di lapangan (RT→RW→Satlinmas→Kepala Desa mengonsolidasi dulu sebelum diteruskan, 01 §3) dan mencegah kecamatan/kabupaten kebanjiran notifikasi untuk laporan warga yang belum terverifikasi/mentah.

**Mekanisme — diusulkan sebagai default v1**: *polling*, bukan push/webhook. OpenDK dan OpenKab sama-sama tidak punya tabel lokal dan membaca lewat API (02 §1–2) — jadi default paling konsisten dengan pola arsitektur yang sudah ada adalah **scheduled job** (Laravel Task Scheduling di sisi OpenKab) yang memanggil `GET /laporan-bencana?status=diverifikasi&diperbarui_sejak=<cursor>` secara berkala (mis. tiap 1–5 menit), lalu membuat notifikasi in-app (Laravel Notification, channel database) untuk user bertanda `laporan-bencana-read`. Push/webhook sungguhan adalah peningkatan untuk iterasi berikutnya jika *latency* 1–5 menit terbukti tidak cukup — **tidak diasumsikan dibutuhkan di v1**.

**Jika iterasi push dibutuhkan nanti — mekanisme yang disarankan (keputusan sudah dipertimbangkan, dicatat di sini supaya tidak didebat ulang)**:

- **Ditolak: database trigger sinkron di `database gabungan` yang langsung memanggil HTTP.** MySQL/MariaDB tidak punya HTTP client native — ini butuh UDF tidak aman (`sys_exec`/curl UDF). Lebih parah, trigger berjalan *di dalam* transaksi yang sama dengan submit/verifikasi laporan warga, jadi kalau endpoint OpenKab lambat/down, itu langsung mengikat kemampuan warga menyimpan laporan ke uptime OpenKab — coupling yang justru ingin dihindari push.
- **Disarankan: push level-aplikasi dari OpenSID, lewat job antrian (queue) yang di-dispatch setelah transaksi commit** (mis. `DB::afterCommit` + queue berbasis tabel `jobs`), bukan panggilan HTTP sinkron langsung di controller. Ini memberi jaminan atomicity yang sama seperti pola *transactional outbox* (baris job tercatat bersamaan dengan perubahan status, tidak hilang kalau proses crash tepat setelah commit) tanpa menaruh logika di skema database — logikanya tetap di kode aplikasi OpenSID yang bisa di-test dan di-deploy lewat jalur normal. Worker queue yang melakukan panggilan HTTP-nya, dengan retry/backoff bawaan queue kalau OpenKab sedang tidak bisa dihubungi.
- **Biaya yang sama terlepas dari pilihan mekanisme pengirim**: OpenKab tetap butuh endpoint webhook baru yang diautentikasi (HMAC signing per kabupaten, rate limit, CSRF-exempt) — ini bukan sesuatu yang dihindari oleh salah satu opsi, jadi bukan faktor pembeda.

**Payload minimum** (dibaca lewat `LaporanBencanaApiService` / analognya di OpenDK):

```
{
  "id_laporan": "...",
  "jenis_bencana_kode": "...",
  "lokasi": { "desa": "...", "kecamatan": "...", "kabupaten": "..." },
  "waktu_kejadian": "...",
  "ringkasan_korban": { "meninggal": 0, "mengungsi": 0, "terdampak": 0 },
  "status": "diverifikasi",
  "diverifikasi_oleh": "...",
  "diverifikasi_pada": "...",
  "tautan_detail": "..."
}
```

`ringkasan_korban` sengaja berupa angka agregat, bukan data pribadi per-korban — detail individu tetap di database gabungan, diakses lewat permission terpisah jika benar-benar dibutuhkan (di luar skop notifikasi).

### 5.1b. Saluran notifikasi eksternal (email/WA/Telegram) — slice terpisah, **bukan** bagian Komponen 1

**Status**: usulan ke depan, dicatat sekarang supaya OpenSID/OpenDK/OpenKab tidak mendesain dengan asumsi notifikasi selamanya in-app saja — **tidak** mengubah skop build Komponen 1 (5.1 tetap berlaku apa adanya: in-app, polling, channel database).

**Kenapa dibutuhkan**: notifikasi in-app saja berisiko tidak efektif — pejabat Pemda (BPBD/Pusdalops-PB, dan analognya di kecamatan untuk OpenDK) tidak selalu membuka OpenKab/OpenDK secara rutin, sehingga notifikasi yang hanya muncul di dalam aplikasi bisa terlewat justru saat paling dibutuhkan (tanggap darurat).

**Kenapa jadi slice sendiri, bukan ditambahkan ke Komponen 1**: ini kebutuhan integrasi (gateway WhatsApp/Telegram, konfigurasi SMTP, data kontak, preferensi channel per pengguna) yang sepenuhnya ortogonal dari logika baca/notifikasi in-app yang sudah dispesifikasikan di 5.1 — tidak mengubah satupun FR yang sudah ada, murni aditif. Berlaku untuk **OpenKab maupun OpenDK** (keduanya punya pola permission `*-read` yang sama), jadi kontrak ini sengaja ditulis di sini (bukan di spec satu aplikasi saja) supaya kedua sisi mendesain terhadap kontrak yang sama.

**Yang sudah disepakati**:
- **Pemicu notifikasi sama persis dengan 5.1** — status mencapai `diverifikasi`, tidak ada event/trigger baru yang perlu dibangun di sisi database gabungan.
- **Channel kandidat**: email, WhatsApp, Telegram — dipilih karena paling umum dipakai pejabat Pemda di lapangan (bukan daftar tertutup; bisa bertambah).
- **Struktur slice**: satu spec baru (mis. `notifikasi-multisaluran`), bukan satu spec per channel — tiap channel jadi User Story berprioritas sendiri (P1/P2/P3) sehingga bisa dirilis bertahap (mis. email dulu, lalu WA) tanpa menunggu semuanya selesai sekaligus.

**Yang sengaja belum diputuskan di sini — terbuka untuk `/speckit.clarify` saat slice itu digarap**:
- Penyimpanan & manajemen data kontak (nomor WA, chat ID Telegram, alamat email per pejabat) — di mana disimpan, siapa yang memelihara, dan model opt-in/consent-nya.
- Pilihan gateway/provider WhatsApp Business API (termasuk kebutuhan template pesan pra-disetujui untuk pesan proaktif di luar jendela sesi) dan manajemen bot token Telegram per kabupaten/kecamatan.
- Kepemilikan biaya gateway pihak ketiga (per instansi kabupaten/kecamatan, atau terpusat).
- Preferensi channel per pengguna (wajib semua channel, atau pengguna memilih sendiri) dan penanganan volume tinggi (apakah notifikasi dibatasi/digabung saat banyak laporan terverifikasi bersamaan, supaya tidak jadi badai pesan WA/Telegram ke satu nomor).

### 5.2 Penerusan eksternal — PetaBencana.id/BencanaBot & InAWARE

Rujuk [02 §6.1](02-desain-arsitektur-sistem.md) untuk analisis lengkap Opsi A vs. Opsi B. Keputusan untuk Komponen 1:

**Wajib di Komponen 1 — Opsi B (lewat PetaBencana.id/BencanaBot)**:
- **Pemicu**: sama dengan notifikasi internal (5.1) — laporan diteruskan saat status `diverifikasi`, bukan `baru`. Alasan sama: PetaBencana.id sendiri berbasis crowdsourcing mentah (laporan belum tentu terverifikasi); nilai tambah dari OpenSID-ekosistem justru pada **status "terverifikasi perangkat desa"**, jadi mengirim laporan `baru` (belum diverifikasi) menghilangkan diferensiasi itu.
- **Mekanisme**: OpenSID (atau layanan yang mengakses database gabungan atas nama OpenSID-ekosistem) memanggil **Authenticated API** PetaBencana.id (`docs.petabencana.id`) saat transisi ke `diverifikasi`.
- **Field yang dikirim**: subset yang cocok dengan skema PetaBencana.id — titik lokasi (koordinat), jenis bencana, waktu kejadian, ringkasan singkat. **Bukan** seluruh skema bagian 2 (data korban/kerusakan detail tidak dikirim keluar, tetap di database gabungan).
- **Pertanyaan terbuka yang diwarisi, belum dijawab di sini** (02 §6.1): apakah PetaBencana.id punya mekanisme untuk menandai data masuk sebagai "sumber terverifikasi desa" (bukan crowdsourcing anonim) — perlu konfirmasi langsung ke Yayasan Peta Bencana sebelum `/speckit.plan`. Jika tidak ada mekanisme itu, nilai diferensiasi hilang dan keputusan ini perlu ditinjau ulang.
- Jalur ke InAWARE lewat PetaBencana.id (pipeline PetaBencana.id → InAWARE) **sudah terbukti berjalan secara operasional** (02 §6.1) — Komponen 1 tidak perlu membangun jalur terpisah ke InAWARE untuk ini; cukup integrasi ke PetaBencana.id saja.

**Tidak wajib di Komponen 1 — Opsi A (push langsung ke InAWARE)**:
- Butuh kemitraan institusional dengan PDC/BNPB (negosiasi, bukan API self-service) — **tidak diblokir oleh Komponen 1**, tapi juga **tidak jadi syarat rilisnya**. Dikejar paralel sebagai inisiatif institusional jangka menengah (02 §6.1 rekomendasi poin 2), di luar jalur teknis dokumen ini.

## 6. Dependensi per aplikasi (ringkas)

| Aplikasi | Yang perlu dibangun |
|---|---|
| OpenSID | Skema "Laporan Bencana" di database gabungan (field bagian 2) + form capture + listing/verifikasi UI + integrasi Authenticated API PetaBencana.id/BencanaBot saat `diverifikasi` (bagian 5.2) |
| LayananDesa | Form capture warga, field identik dengan OpenSID, menulis ke database gabungan yang sama |
| KelolaDesa | UI listing laporan masuk + aksi verifikasi (`baru` → `diverifikasi`) |
| OpenDK | Konsumen API read-only ke database gabungan + job polling notifikasi (bagian 5) + penerima notifikasi kecamatan (siapa persisnya: pertanyaan terbuka, 01 §8 poin 9) |
| OpenKab | `LaporanBencanaApiService` baru + permission `laporan-bencana-read`/`-write` (hanya `-read` dipakai di Komponen 1) + job polling notifikasi + UI listing+detail (read-only) |

## 7. Non-tujuan (eksplisit di luar Komponen 1)

- Triase/verifikasi BPBD dan status `diteruskan`/`ditindaklanjuti`/`selesai`.
- Penyusunan KIB resmi (03 gap #1).
- Taksiran kerugian Rp, kebutuhan sumber daya/bantuan, rekomendasi status darurat.
- Form KB (2.2 lengkap), Jitupasna (2.3), Form PD (2.1) — prabencana/pascabencana tetap di luar skop (lihat Ringkasan Eksekutif 03).
- Push langsung ke InAWARE (Opsi A, 02 §6.1) — kemitraan institusional jangka menengah, tidak jadi syarat rilis Komponen 1 (lihat 5.2).
- Integrasi ke DIBI (02 §6) — hanya API katalog read-only BNPB, tidak relevan untuk arah pengiriman data komponen ini.
- Pertanggungjawaban Dana Desa (jalur paralel, 03 §5 & gap #5) — tetap dokumentasi-only sampai ada komponen khusus.
- Push/webhook notifikasi realtime — v1 pakai polling (bagian 5).
- Konfigurasi per-Perbup kabupaten (03 gap #5/#6) — kontrak ini generik; penyesuaian per kabupaten adalah keputusan konfigurasi, bukan kode berbeda.

## Sumber

- [00-statistik-bencana-dan-urgensi.md](00-statistik-bencana-dan-urgensi.md) — urgensi & data dampak.
- [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md) — aktor, alur pelaporan desa→kecamatan→kabupaten, pertanyaan terbuka §8.
- [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md) — topologi sistem (§1), pola "API Satu Data" (§2), pertanyaan desain terbuka (§4).
- [03-kebutuhan-data-pemangku-kepentingan-dan-sistem.md](03-kebutuhan-data-pemangku-kepentingan-dan-sistem.md) — siklus bencana (§1.0), skema field sintesis (§5), gap (§6).
- `AGENTS.md` (root repo) — alur Speckit (`/speckit.specify` → `/speckit.plan` → `/speckit.tasks` → `/speckit.implement`) dan aturan migrasi database OpenKab.
