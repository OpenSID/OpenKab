# Statistik Bencana Indonesia 2023–2026 dan Urgensi Sistem Informasi Bencana

**Tanggal**: 2026-12-28
**Status**: Draf — data pendukung untuk justifikasi fitur Info Bencana (OpenSID + OpenKab)
**Konteks**: Sebagian pemangku kepentingan/komunitas belum yakin fitur alur informasi bencana ini prioritas. Dokumen ini mengumpulkan data resmi (BNPB, BPS) tentang tren kejadian dan dampak bencana tiga-empat tahun terakhir, khususnya yang menimpa desa, untuk memberi perspektif kuantitatif atas urgensi tersebut.

**Diagram & data interaktif**: [Statistik Bencana Indonesia 2023–2026: Dampak terhadap Desa](https://claude.ai/artifact/APLLPuVE7rhq1MY7ySYyCx) — versi visual (grafik batang, kartu statistik) dari data di dokumen ini, termasuk update 2026.

<table><tr>
<td><img src="images/statistik-bencana-01-hook-dampak-2025.png" width="360" alt="12,1 juta warga Indonesia terdampak & mengungsi akibat bencana alam di 2025"></td>
<td><img src="images/statistik-bencana-02-tren-kejadian.png" width="360" alt="Tren jumlah kejadian bencana nasional 2023-2026"></td>
</tr><tr>
<td><img src="images/statistik-bencana-03-dampak-manusia-material.png" width="360" alt="Dampak manusia dan material akibat bencana 2023-2025"></td>
<td><img src="images/statistik-bencana-04-desa-garis-depan.png" width="360" alt="Desa adalah garis depan bencana di Indonesia - 39,1% desa pernah mengalami bencana alam"></td>
</tr></table>

![Ini bukan teori — terjadi lagi persis setahun kemudian: studi kasus Sumatra November 2025 dan Desember 2026](images/statistik-bencana-05-studi-kasus-sumatra.png)

---

## Ringkasan eksekutif

1. **Jumlah kejadian bencana per tahun berfluktuasi, bukan naik linear** — 5.400 (2023) → 3.292 (2024) → 4.727 (2025) → ±2.750 (2026, _year-to-date_ per ~22 Desember). Argumen "bencana makin sering terjadi" **tidak didukung kuat** oleh data ini dan sebaiknya tidak dipakai sebagai alasan utama.
2. **Argumen yang didukung kuat oleh data: dampak per kejadian makin berat.** Korban meninggal & hilang naik **+510%** (308 → 1.880) dan rumah rusak naik **+496%** (47.214 → 281.199) dari 2023 ke 2025 — jauh melampaui kenaikan jumlah kejadian itu sendiri. Ini konsisten dengan pola bencana hidrometeorologi yang makin intens (bukan sekadar makin sering), sejalan dengan proyeksi perubahan iklim BMKG/BNPB.
3. **Hampir 4 dari 10 desa di Indonesia (39,1%) mengalami bencana alam** dalam periode survei BPS 2024–Mei 2025 — ini bukan masalah yang terisolasi di beberapa daerah, tapi menyentuh mayoritas kabupaten di Indonesia.
4. **>99% dari seluruh kejadian setiap tahun adalah bencana hidrometeorologi** (banjir, longsor, cuaca ekstrem, karhutla, kekeringan) — jenis bencana yang paling bergantung pada **laporan cepat dari lokasi kejadian** (bukan sistem deteksi dini otomatis seperti gempa/tsunami), menjadikan pelaporan berjenjang desa → kecamatan → kabupaten sebagai mata rantai kritis, bukan sekadar administratif.
5. **Pola berulang di Sumatra adalah bukti langsung, bukan hipotesis**: wilayah yang sama (Aceh, Sumatra Utara, Sumatra Barat) dilanda banjir bandang/longsor besar di **akhir November 2025** (4.491 desa terdampak, 22–29 desa hilang) **dan kembali** di **pertengahan-akhir Desember 2026** (lihat bagian 6) — nyaris persis satu tahun kemudian, di kabupaten yang tumpang tindih. Dalam kedua kejadian, laporan resmi berulang kali mencatat *"korban/dampak masih dalam pendataan"* beberapa hari setelah kejadian — gejala langsung dari absennya jalur pelaporan desa yang cepat dan terstruktur ke kabupaten.
6. **Kesimpulan**: data ini tidak mendukung narasi "makin sering", tapi mendukung dengan kuat narasi **"makin berat dampaknya, menyentuh makin banyak desa, dan berulang di wilayah yang sama — sementara kabupaten/BPBD masih bergantung pada pendataan manual yang lambat."** Itulah celah yang coba ditutup oleh fitur Info Bencana OpenSID/OpenKab (lihat [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md)). Lihat bagian 7 untuk uraian kesimpulan lengkap.

---

## 1. Tren jumlah kejadian bencana nasional, 2023–2026

| Jenis bencana | 2023 | 2024 | 2025 | 2026 (YTD, ~22 Des) |
|---|---:|---:|---:|---:|
| Banjir | 1.255 | 1.420 | 2.009 | *(lihat catatan)* |
| Kebakaran hutan & lahan | 2.051 | 973 | 1.329 | *(lihat catatan)* |
| Cuaca ekstrem | 1.261 | 733 | 958 | *(lihat catatan)* |
| Tanah longsor | 591 | 27 | 330 | *(lihat catatan)* |
| Kekeringan | 174 | 89 | 37 | *(lihat catatan)* |
| Lainnya (gempa, gunung api, tsunami, gelombang pasang/abrasi) | 68 | 50 | 64 | *(lihat catatan)* |
| **Total** | **5.400** | **3.292** | **4.727** | **≈2.750** |
| % bencana hidrometeorologi | 99,35% | ~99% | 99,26% | 99,31% |

*Catatan 2026*: Pusdatinkom BNPB belum merilis rincian per-jenis untuk 2026 secara terstruktur (dataset DIBI tahunan baru dibuat BNPB setelah tahun berjalan selesai); lima jenis yang disebut paling dominan dalam siaran pers per 23 Desember 2026 — **banjir, karhutla, cuaca ekstrem, tanah longsor, kekeringan** — urutannya sama dengan tahun-tahun sebelumnya, tapi tanpa angka resmi per jenis. Angka total 2026 juga **belum final** — akan terus bertambah sampai akhir tahun dan baru dikonsolidasikan BNPB ke DIBI pada semester pertama 2027 (pola yang sama terlihat pada 2024/2025: angka awal tahun berikutnya biasanya lebih rendah dari angka final setelah verifikasi susulan).

**Pembacaan**: jumlah kejadian **tidak naik secara konsisten** — turun tajam dari 2023 ke 2024 (perubahan metode pencatatan BNPB turut berperan, lihat catatan metodologi di bagian 8), lalu naik lagi di 2025, dan 2026 diperkirakan mendekati level 2024–2025. Yang konsisten di keempat tahun: **bencana hidrometeorologi mendominasi >99% kejadian setiap tahun**, dan banjir+karhutla+cuaca ekstrem selalu menjadi tiga jenis teratas.

---

## 2. Dampak manusia & material, 2023–2025

| Dampak | 2023 | 2024 | 2025 | Perubahan 2023→2025 |
|---|---:|---:|---:|---:|
| Meninggal & hilang | 308 | 603 | 1.880 | **+510%** |
| Luka-luka | 5.795 | 11.531 | 6.799 | +17% |
| Terdampak & mengungsi (gabungan) | 8.491.288 | 8.136.271 | 12.110.118 | +43% |
| Rumah rusak (berat+sedang+ringan) | 47.214 | 80.304 | 281.199 | **+496%** |

**Pembacaan**: meskipun jumlah *kejadian* relatif stabil/menurun, **jumlah korban jiwa dan rumah rusak melonjak drastis** — korban meninggal+hilang naik lebih dari 6 kali lipat, rumah rusak naik hampir 6 kali lipat, hanya dalam dua tahun. Ini adalah argumen paling kuat secara data: **tiap kejadian bencana kini jauh lebih merusak dibanding tiga tahun lalu**, bukan sekadar lebih sering.

### Konteks 2026 (sebagian tahun)

- **471 orang meninggal dunia** akibat bencana sepanjang 2026 per ~23 Desember (BNPB, Pusdatinkom) — belum termasuk potensi penambahan di sisa Desember.
- Banjir ekstrem di Kabupaten Bogor (20 Desember 2026) berdampak pada puluhan unit rumah di Kecamatan Cariu dan Cigudeg — satu dari puluhan kejadian lokal yang terjadi hampir tiap minggu sepanjang Desember 2026.
- Angka 2026 ini bersifat **sementara/berjalan** (BNPB menyebut "ada penambahan 14 bencana" hanya dalam dua hari saat laporan 23 Desember dirilis) — pola yang konsisten dengan seluruh tahun sebelumnya: angka awal selalu direvisi naik.

---

## 3. Hampir 4 dari 10 desa mengalami bencana alam

Survei **Potensi Desa (Podes) BPS**, periode **2024–Mei 2025** (cakupan nasional, basis seluruh desa/kelurahan):

| Jenis bencana | % desa terdampak |
|---|---:|
| **Bencana alam apa pun** | **39,1%** |
| Banjir | 18,3% |
| Gempa bumi | 13,64% |
| Tanah longsor | 8,03% |
| Angin puyuh / puting beliung | 4,64% |

Sebaran per provinsi (jumlah desa, bukan persentase): gempa bumi terbanyak di **Jawa Barat** (1.870 desa), **Aceh** (1.665), **Sumatra Utara** (1.221); tanah longsor terbanyak di **Jawa Barat** (1.383), **Jawa Tengah** (1.068), **NTT** (539); angin puyuh terbanyak di **Jawa Tengah** (622), **Jawa Timur** (602), **Jawa Barat** (495).

### Snapshot lebih baru: Podes 2026 (periode Januari 2025–Mei 2026)

BPS merilis pembaruan Podes dengan periode lebih panjang (Januari 2025–Mei 2026, hasil pemutakhiran 15 April–14 Mei 2026, mencakup 84.202 dari 84.248 desa/kelurahan/UPT di Indonesia). Karena satu desa bisa mengalami lebih dari satu jenis bencana dalam periode ini, angka berikut **tidak bisa dijumlahkan jadi satu total** — masing-masing adalah jumlah desa yang pernah mengalami jenis bencana tersebut:

| Jenis bencana | Jumlah desa (pernah terdampak) |
|---|---:|
| Banjir | 16.052 |
| Gempa bumi | 11.359 |
| Tanah longsor | 7.502 |
| Angin puyuh / puting beliung / topan | 5.709 |
| Banjir bandang | 2.110 |
| Kekeringan | 1.741 |
| Gelombang pasang laut | 1.285 |
| Kebakaran hutan & lahan | 833 |
| Abrasi | 805 |
| Gunung meletus | 249 |
| Tsunami | 3 |
| **Tidak mengalami bencana alam** | **48.138** (57% dari desa terdata) |

**Pembacaan**: dengan rentang waktu yang diperpanjang sampai Mei 2026, **banjir tetap jenis bencana yang paling banyak menimpa desa**, diikuti gempa bumi dan tanah longsor — konsisten dengan temuan survei periode sebelumnya maupun data kejadian nasional di bagian 1.

---

## 4. Mengapa pelaporan tingkat desa penting: >99% bencana adalah hidrometeorologi

Bencana hidrometeorologi (banjir, longsor, cuaca ekstrem, karhutla, kekeringan) secara konsisten menyumbang **>99% dari seluruh kejadian bencana setiap tahun** (99,35% di 2023; 99,26% di 2025; 99,31% di 2026 YTD) — hanya sebagian kecil (<1%) yang merupakan bencana geologi (gempa bumi, letusan gunung api, tsunami).

Perbedaan ini penting secara arsitektural:

- **Bencana geologi** (gempa, tsunami) punya jalur deteksi-dini otomatis via sensor BMKG — informasi awal tidak bergantung pada laporan manusia di lokasi.
- **Bencana hidrometeorologi** — yang mencakup hampir seluruh kejadian — **bergantung pada laporan dari lapangan** (pengamatan curah hujan, ketinggian air, longsor yang terjadi, titik jalan terputus) yang secara alami pertama kali diketahui oleh **perangkat desa dan warga**, bukan oleh sensor otomatis.

Artinya: **kecepatan dan kelengkapan pelaporan desa → kecamatan → kabupaten secara langsung menentukan seberapa cepat BPBD kabupaten bisa merespons** mayoritas mutlak bencana yang terjadi di Indonesia.

---

## 5. Studi kasus: banjir bandang & longsor Sumatra, akhir November 2025

- **4.491 desa** terdampak di tiga provinsi (Aceh, Sumatra Utara, Sumatra Barat).
- **22–29 desa** dilaporkan hilang / tidak lagi dapat diidentifikasi secara fisik (angka berbeda antar sumber: Kementerian Desa menyebut 29, sumber lain menyebut 22 — tidak ada rujukan tunggal yang terverifikasi silang).
- **1.580 kantor desa** rusak.
- **1.100+ korban jiwa, hilang, dan luka-luka** secara nasional akibat kejadian ini (per pernyataan Kepala BNPB, 29 Desember 2025).
- BPBD dan BNPB berulang kali melaporkan **beberapa kecamatan di Sumatra Barat masih terisolasi** beberapa hari setelah kejadian — menunjukkan putusnya jalur komunikasi/akses ke desa-desa terdampak persis saat informasi paling dibutuhkan.

---

## 6. Studi kasus berulang: banjir Sumatra, Desember 2026 — persis satu tahun kemudian

Pada **pertengahan–akhir Desember 2026**, wilayah yang hampir sama kembali dilanda banjir dan longsor — hampir tepat satu tahun setelah kejadian November 2025 di bagian 5:

| Lokasi | Dampak (per ~21 Desember 2026) |
|---|---|
| **Dharmasraya**, Sumatra Barat (dampak terparah) | 8.151 jiwa terdampak, 2.130 rumah terendam, 130 jiwa mengungsi, 15 nagari di 8 kecamatan; status tanggap darurat ditetapkan 20 Des 2026 – 2 Jan 2027 |
| **Lima Puluh Kota**, Sumatra Barat | 2.069 jiwa terdampak, banjir meluas ke 12 kecamatan |
| **Agam**, Sumatra Barat | Banjir & longsor di 11 dari 16 kecamatan (17–22 Des), 1 warga meninggal |
| **Solok**, Sumatra Barat | Banjir & longsor di 5 kecamatan / 3 nagari; "korban jiwa masih dalam pendataan" |
| **Aceh Selatan**, Aceh | 17 gampong (desa) di 4 kecamatan, 144 KK / 589 jiwa terdampak; data di luar satu kecamatan "masih dikumpulkan" |
| **Subulussalam**, Aceh | Banjir menggenangi kawasan pondok pesantren di Desa Dasan Raja |
| **Tapanuli Tengah**, Sumatra Utara | 8 kecamatan, 2 kelurahan, 2 desa terdampak; korban masih dalam pendataan |
| **Provinsi Sumatra Barat (total)** | **9.765 KK terdampak** banjir & longsor di **14 kabupaten/kota** (BPBD Sumbar, 21 Des 2026) |

Aceh bahkan telah **menetapkan status siaga darurat bencana hidrometeorologi** untuk periode **11 November 2026 – 31 Januari 2027** — mengantisipasi risiko musim hujan yang sama persis dengan yang memicu bencana besar tahun sebelumnya.

**Mengapa ini penting untuk argumen urgensi:**

1. **Ini bukan kejadian langka ("sekali dalam seabad")** — wilayah yang sama terdampak banjir besar dua tahun berturut-turut, pada bulan yang hampir sama (November–Desember), konsisten dengan pola musim hujan tahunan.
2. **Pola pendataan yang sama juga berulang**: di kedua kejadian (2025 dan 2026), laporan resmi berkali-kali menyebut data "masih dalam pendataan" atau "masih dikumpulkan" beberapa hari setelah kejadian, dan beberapa kecamatan sempat terisolasi — gejala konkret dari **tidak adanya jalur pelaporan terstruktur dan cepat dari desa ke kabupaten**, persis gap yang dirancang untuk ditutup oleh `LaporanBencanaApiService` (lihat [02-desain-arsitektur-sistem.md § 2](02-desain-arsitektur-sistem.md)).
3. **Desa adalah satuan analisis yang tepat**: laporan dampak secara konsisten dipecah per desa/nagari/gampong (bukan hanya per kabupaten) — 15 nagari di Dharmasraya, 17 gampong di Aceh Selatan, 2 desa + 2 kelurahan di Tapanuli Tengah — menunjukkan bahwa BPBD/BNPB sendiri sudah butuh granularitas tingkat desa untuk memahami skala kejadian, tapi harus mengumpulkannya secara manual/lambat dari laporan lapangan yang terpisah-pisah.

---

## 7. Kesimpulan: mengapa sistem informasi bencana yang efektif dibutuhkan

Menggabungkan seluruh data di atas, berikut kesimpulan yang relevan untuk meyakinkan pihak yang masih ragu atas prioritas fitur ini:

1. **Skala masalah bukan anekdot.** Hampir 4 dari 10 desa di Indonesia (39,1%) sudah pernah mengalami bencana alam dalam periode survei terakhir, dan >99% dari seluruh kejadian bencana setiap tahun adalah bencana hidrometeorologi yang pertama kali diketahui oleh warga dan perangkat desa — bukan oleh sensor atau sistem deteksi otomatis. Tanpa jalur pelaporan yang baik dari desa, kabupaten secara struktural selalu tertinggal informasi untuk mayoritas mutlak bencana yang terjadi di wilayahnya.
2. **Dampak per kejadian memburuk lebih cepat daripada jumlah kejadian itu sendiri.** Korban jiwa naik 510% dan rumah rusak naik 496% dari 2023 ke 2025 — jauh melampaui kenaikan jumlah kejadian (yang justru sempat turun). Ini berarti **taruhannya semakin tinggi untuk setiap keterlambatan atau kegagalan pelaporan**, bukan semakin rendah.
3. **Pola kejadian berulang di wilayah yang sama (bagian 5 & 6) membuktikan bahwa kebutuhan ini akan datang lagi, bukan sekadar "pernah terjadi sekali."** Aceh bahkan sudah secara resmi mengantisipasi risiko ini lewat status siaga darurat untuk musim hujan 2026/2027 — menunjukkan pemerintah daerah sendiri sudah menyadari risikonya berulang, namun belum tentu punya alat untuk menangani arus informasi dari desa secara efektif saat kejadian terjadi.
4. **Gejala gap pelaporan sudah terlihat berulang kali di catatan resmi** — frasa seperti "data masih dalam pendataan", "kecamatan masih terisolasi", dan laporan yang baru lengkap berhari-hari setelah kejadian, muncul konsisten di kedua kejadian besar (2025 dan 2026). Ini bukan dugaan desain, melainkan pola yang terdokumentasi di pemberitaan resmi BPBD/BNPB sendiri.
5. **BPBD/BNPB sudah bekerja dengan granularitas desa** (nagari, gampong, kelurahan disebut eksplisit di setiap laporan kejadian) — artinya kebutuhan datanya sudah ada; yang hilang adalah **jalur digital terstruktur** agar data itu mengalir dari OpenSID di desa ke OpenKab di kabupaten secara near-real-time, alih-alih direkap manual dari laporan lapangan yang terpisah-pisah (pola arsitektur yang sudah dirancang di [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md)).
6. **Keterbatasan cakupan (self-hosted, lihat 02-desain-arsitektur-sistem.md § 7) justru memperkuat urgensi menata jalur SiapPakai dengan baik**, karena untuk desa self-hosted, jalur ke kabupaten sudah inheren tidak langsung (lewat InAWARE) — menjadikan jalur langsung di platform SiapPakai sebagai satu-satunya kesempatan untuk mendapatkan integrasi near-real-time desa→kabupaten yang ideal.

Singkatnya: data tidak mendukung klaim "bencana makin sering", tapi mendukung dengan sangat kuat klaim **"bencana makin merusak, menyentuh makin banyak desa, berulang di wilayah yang sama, dan BPBD/BNPB sendiri secara konsisten kesulitan mendapatkan data desa secara cepat — persis masalah yang dirancang untuk diselesaikan fitur ini."**

---

## 8. Sumber & catatan metodologi

**Sumber data:**
- BNPB, **Data Informasi Bencana Indonesia (DIBI)** — dataset *Kompilasi Data Kejadian dan Dampak Bencana 2024* & *2025* ([data.bnpb.go.id](https://data.bnpb.go.id), diakses langsung lewat API publik CKAN-nya, 28 Desember 2026).
- BNPB, *Data Bencana Indonesia 2023* (buku tahunan resmi, diterbitkan Februari 2024).
- BPS, *Statistik Potensi Desa Indonesia 2025* dan pembaruan Podes 2026 (via ringkasan Databoks/Katadata, karena data mentah BPS tidak dapat diakses langsung — lihat catatan di bawah).
- Pemberitaan resmi yang mengutip BNPB/BPBD untuk data 2026 (year-to-date) dan kejadian Desember 2026: IDN Times, detikNews, Metro TV News, RRI, Bisnis.com.
- [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md) dan [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md) — dokumen desain yang dijustifikasi oleh data ini.

**Catatan metodologi (penting dibaca sebelum mengutip angka di atas):**

1. **Perubahan metode pencatatan BNPB (2024–2025).** BNPB mengubah definisi/metode pencatatan kejadian bencana berdasarkan Peraturan BNPB No. 5 Tahun 2025, menyebabkan pemberitaan menyebut angka 2024 yang berbeda-beda tergantung metode dan waktu kutip (2.107 dengan metode baru vs. 3.472 di buku data awal vs. 5.593 bila memakai metode lama). Dokumen ini memakai **data live DIBI yang diambil langsung dari API resmi BNPB** (bukan dikutip dari pemberitaan), yang pada pengecekan silang **cocok persis** dengan total rumah rusak resmi di buku data BNPB 2024 (80.304 unit) dan dengan total kejadian resmi di Laporan Kinerja BNPB 2025 (4.727 kejadian) — sehingga angka 2024/2025 di dokumen ini punya tingkat keyakinan tinggi.
2. **Dataset DIBI terus diperbarui (verifikasi susulan).** Angka yang diambil "live" dari DIBI akan terus direvisi setelah tahun berjalan (laporan baru diverifikasi dan ditambahkan berbulan-bulan setelah kejadian) — sehingga angka 2024 dan 2025 di dokumen ini adalah **snapshot per 28 Desember 2026**, bukan angka final-tetap, meski sudah jauh lebih stabil dibanding angka awal tahun berikutnya.
3. **Angka 2026 bersifat sementara.** Belum ada dataset DIBI terstruktur untuk 2026 (baru dibuat BNPB setelah tahun berjalan selesai, biasanya pertengahan tahun berikutnya) — seluruh angka 2026 di dokumen ini berasal dari pemberitaan yang mengutip siaran pers BNPB per ~22–23 Desember 2026, dan akan direvisi naik pada konsolidasi resmi berikutnya (pola yang konsisten terlihat pada data 2024/2025).
4. **Perbedaan skema "terdampak" vs "mengungsi".** Buku data BNPB 2023 menggabungkan kolom "Mengungsi dan Terdampak" jadi satu angka; dataset DIBI 2024/2025 memisahkan keduanya menjadi kolom "Terdampak" dan "Mengungsi" terpisah. Dokumen ini menjumlahkan keduanya untuk 2024/2025 agar sebanding dengan angka gabungan 2023.
5. **Jumlah desa "hilang" pada kejadian Sumatra 2025 berbeda antar sumber** (22 vs. 29) — keduanya dicantumkan karena tidak ada rujukan tunggal yang terverifikasi silang pada saat dokumen ini disusun.
6. **Data BPS Potensi Desa (Podes) diakses lewat ringkasan pihak ketiga (Databoks/Katadata), bukan tabel resmi BPS langsung** — akses langsung ke `bps.go.id` gagal (HTTP 403) saat penyusunan dokumen ini. Tabel "Number of Villages (Kelurahan) that had Natural Disaster by Province" di situs BPS sebaiknya dicoba lagi lewat browser biasa (bukan automated fetch) untuk verifikasi silang dan untuk mendapatkan rincian per-provinsi yang lebih lengkap, termasuk tren multi-tahun yang saat ini belum berhasil diambil.
7. **Angka 2026 Desember (Sumatra)** diambil dari pemberitaan BPBD Sumbar dan BNPB per 21 Desember 2026 — kemungkinan sudah berubah signifikan (naik) sejak dokumen ini disusun, mengingat status tanggap darurat Dharmasraya baru berakhir 2 Januari 2027.
