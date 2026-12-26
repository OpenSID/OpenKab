# Riset Awal: Sistem Eksisting & Pemangku Kepentingan Informasi Bencana

**Tanggal**: 2026-12-26
**Status**: Draft investigasi awal (pra-spec)
**Konteks**: Banjir Sumatera Barat — desa mengeluhkan BPBD/instansi daerah tidak menerima informasi kejadian secara tepat waktu dan akurat, sehingga bantuan terlambat/tidak efektif.

## 1. Sistem/aplikasi yang sudah ada

### Nasional (BNPB)
- **InaRISK** — peta risiko bencana berbasis GIS (web + mobile) milik BNPB. Per Feb 2026, BNPB menyatakan InaRISK mulai terintegrasi dengan data BMKG, Basarnas, dan CCTV jalan. Ini peta risiko/monitoring, **bukan** alur pelaporan kejadian dari desa.
- **DIBI (Data Informasi Bencana Indonesia)** — basis data kejadian bencana nasional milik BNPB (tercatat ~42.397 kejadian 2015–2025). BNPB berharap pemda terhubung ke DIBI nasional, tapi ini bersifat basis data historis/rekap, bukan sistem notifikasi real-time ke instansi tanggap darurat.
- **Peraturan BNPB No. 9/2025** — terkait Dana Bersama Penanggulangan Bencana, mulai berlaku 17 Maret 2026, mengamanatkan pembentukan sistem informasi pendukung (perlu ditelusuri lebih lanjut apakah ini relevan untuk alur pelaporan real-time).
- **Peraturan BNPB No. 7/2025** (menggantikan Perka BNPB No. 1/2012) — tentang Desa dan Kelurahan Tangguh Bencana (Destana), memperluas paradigma dari sekadar kesiapsiagaan.

### Daerah / lokal (ditemukan di literatur akademik — **bukan konfirmasi deployment produksi luas**)
- **SILANA (BPBD Kabupaten Pasaman Barat, Sumbar)** — sistem pelaporan bencana berbasis web (PHP/Laravel), dibangun untuk mengatasi pelaporan yang sebelumnya lewat telepon dan tidak tersimpan terintegrasi. Tujuan: mendukung pelaporan, verifikasi, manajemen, dan monitoring informasi bencana; disebut mencakup notifikasi. Sumber berupa jurnal akademik (MASALIQ vol. 7 no. 1) — fitur detail dan status produksi belum terkonfirmasi dari sumber resmi BPBD.
- **SI-GABAN (Bondowoso)** dan aplikasi mobile BPBD lain (mis. pelaporan erupsi Marapi) — proyek serupa, tampaknya juga berasal dari skripsi/tesis, bukan sistem nasional yang dipakai luas.
- **Kesimpulan penting**: Tidak ditemukan satu sistem resmi, dipakai luas, yang menghubungkan pelaporan real-time dari desa → notifikasi otomatis ke BPBD/Pemda → tampilan publik/dashboard daerah. Yang ada adalah proyek-proyek lokal/akademik yang terpisah-pisah per kabupaten, dan basis data nasional (DIBI/InaRISK) yang sifatnya historis/risk-mapping, bukan alur kejadian real-time dari desa.

### Temuan yang memvalidasi kebutuhan fitur ini
Ombudsman RI (12 Desember 2025, setelah meninjau Kab. Agam, Kab. Tanah Datar, Kota Padang pasca bencana hidrometeorologi Sumbar) menemukan:
- Data antarinstansi tidak sinkron — misalnya Dinas PU menyebut "terisolasi terbatas" sementara BPBD menetapkan "terisolasi", yang memperlambat penetapan prioritas logistik.
- Merekomendasikan **penetapan satu data kebencanaan yang konsisten dan terverifikasi**, diperbarui setiap hari, agar semua instansi memakai data yang sama saat tanggap darurat.
- Warga belum mendapat informasi memadai soal bantuan, jadwal pembukaan akses, dan perkembangan pemulihan.

Kasus konkret: banjir bandang Padang (11 Okt 2026) — warga mengeluh sirene peringatan dini tidak berbunyi, banjir datang tanpa peringatan; kekecewaan warga terhadap BPBD. Banjir Desember 2026 — BPBD Sumbar mencatat 9.765 KK terdampak di 14 kabupaten/kota, bantuan disalurkan "sesuai laporan kabupaten/kota" — mengindikasikan praktik saat ini adalah **pelaporan berjenjang manual** (desa → kecamatan/kabupaten → provinsi), bukan real-time.

**Implikasi untuk desain**: Ini memperkuat value proposition fitur — belum ada "satu data" yang terverifikasi dan real-time antara desa dan BPBD/Pemda. Perlu cek apakah Pemda Sumbar/BNPB berencana menjadikan ini standar (misalnya via regulasi Dana Bersama di atas), supaya alur OpenSID→OpenKab bisa selaras, bukan bersaing dengan standar yang akan ditetapkan.

## 2. Siapa di level kabupaten yang menangani informasi & respons bencana

**BPBD (Badan Penanggulangan Bencana Daerah)** adalah instansi utama, berdasar UU 24/2007 tentang Penanggulangan Bencana dan PP 21/2008; pedoman struktur SKPD kebencanaan terbaru: **Permendagri No. 18/2025**. Detail struktur diatur per Peraturan Bupati masing-masing kabupaten (bervariasi), tapi pola umum:

- **Kalak BPBD** (Kepala Pelaksana) — pimpinan operasional BPBD.
- **Sekretariat**
- **Bidang Pencegahan dan Kesiapsiagaan**
- **Bidang Kedaruratan dan Logistik** — membawahi **Pusdalops-PB**.
- **Bidang Rehabilitasi dan Rekonstruksi**
- **Kelompok Jabatan Fungsional**

### Kedudukan BPBD & Pusdalops-PB dalam struktur pemerintahan
BPBD Kabupaten/Kota dan Pusdalops-PB **sepenuhnya berada di dalam pemerintah kabupaten/kota**, bukan lembaga eksternal/terpisah:

- **BPBD Kabupaten/Kota** berstatus **Perangkat Daerah** (setara Dinas), dibentuk berdasarkan UU 24/2007 dan PP 21/2008, dan bertanggung jawab kepada **Bupati/Walikota**. Di banyak kabupaten, jabatan Kepala Badan dipegang *ex officio* oleh **Sekda** (sebagai unsur pengarah), sementara operasional harian dijalankan oleh **Kepala Pelaksana (Kalak BPBD)** — jabatan struktural ASN, bukan penunjukan dari luar pemerintah daerah.
- **Pusdalops-PB** adalah unit operasional **internal** di dalam BPBD (di bawah Bidang Kedaruratan dan Logistik) — bukan institusi terpisah sama sekali.
- Hierarki kelembagaan: **BNPB** (nasional, di bawah Presiden) → **BPBD Provinsi** (di bawah Gubernur) → **BPBD Kabupaten/Kota** (di bawah Bupati/Walikota). Ini bersifat koordinatif, bukan rantai komando vertikal yang ketat (berbeda dari, misalnya, Polri) — tiap BPBD bertanggung jawab ke kepala daerahnya masing-masing.
- **Implikasi untuk desain**: integrasi tingkat Pemda (seperti OpenKab) berkomunikasi dengan instansi milik kabupaten/kota itu sendiri, bukan lewat otoritas provinsi/nasional terpisah.

### Pusdalops-PB (Pusat Pengendalian Operasi Penanggulangan Bencana)
Ini unit paling relevan untuk fitur notifikasi kita — tugasnya secara eksplisit **menyelenggarakan sistem informasi dan komunikasi penanggulangan bencana**:
- Berada di bawah Bidang Kedaruratan dan Logistik, dipimpin manajer yang bertanggung jawab ke Kalak BPBD melalui kepala bidang.
- Struktur personel (contoh satu kabupaten): pengawas, manajer, supervisor, operator, koordinator administrasi (~15 orang).
- Saat tanggap darurat, mengoordinasikan pembentukan **Pos Komando Tanggap Darurat**.
- Ini kemungkinan adalah **penerima notifikasi** yang tepat secara organisasi untuk alur "desa post info bencana" — bukan Kalak BPBD langsung, dan bukan bidang lain.

### Level desa — Destana (Desa/Kelurahan Tangguh Bencana)
- Program BNPB (awalnya Perka No. 1/2012, kini Peraturan BNPB No. 7/2025), mengklasifikasikan desa: **pratama, madya, utama**; ada standar SNI 8357:2017.
- Tiap desa Destana umumnya punya **Satgas Destana** (satuan tugas tingkat desa) — kemungkinan ini adalah pihak di desa yang akan memposting informasi, tapi:
- **Gap riset**: Belum ditemukan sumber yang merinci peran kepala desa vs. Satgas Destana vs. relawan dalam pelaporan/early warning secara operasional. Perlu ditelusuri langsung ke teks Peraturan BNPB No. 7/2025, atau wawancara dengan BPBD/desa Destana yang sudah berjalan.
- BNPB merilis data ~53.000 desa rawan bencana di Indonesia (skala besar — relevan untuk mempertimbangkan skala & prioritas rollout).

### Pihak lain yang relevan (ditemukan dari temuan Ombudsman)
- **Dinas PU** — data status akses/wilayah terisolasi, pernah tidak sinkron dengan BPBD.
- **BMKG** — data cuaca/peringatan dini, sudah terhubung ke InaRISK.
- **Basarnas** — SAR, terhubung ke InaRISK.
- Implikasi: info bencana di level kabupaten bukan domain tunggal BPBD — kemungkinan OpenKab perlu desain yang memperhitungkan BPBD sebagai pemilik utama alur notifikasi/dashboard, tapi data bisa disilangkan dengan instansi lain untuk validasi (mendukung rekomendasi Ombudsman soal "satu data").

## 3. Pertanyaan terbuka untuk langkah berikutnya
1. Apakah BPBD kabupaten/kota sasaran (mis. Agam, Pasaman Barat, Tanah Datar) sudah punya sistem (seperti SILANA) yang perlu diintegrasikan, atau kosong sama sekali?
2. Siapa persisnya penanggung jawab di desa yang akan memposting dari OpenSID — Kepala Desa, Sekdes, operator OpenSID, atau Satgas Destana?
3. Channel notifikasi apa yang realistis untuk Pusdalops-PB — WhatsApp/SMS gateway, email, atau dashboard yang mereka pantau aktif 24 jam?
4. Apakah ada kewajiban regulasi (mis. turunan Permendagri 18/2025 atau Peraturan BNPB Dana Bersama) yang mengharuskan format/standar data tertentu agar laporan desa "sah" secara administratif untuk pencairan bantuan?
5. Perlu konfirmasi langsung ke BPBD Sumbar/kabupaten terkait, karena sebagian besar temuan di atas berasal dari skripsi/jurnal akademik (SILANA, SI-GABAN, app Marapi), bukan dokumentasi resmi BPBD yang menyatakan sistem itu benar-benar dipakai operasional saat ini.

## Sumber
- [BNPB perkuat kesiapsiagaan jelang Lebaran 2026 — InaRISK terintegrasi BMKG/Basarnas/CCTV](https://www.metrotvnews.com/read/kewCjlYE-bnpb-perkuat-kesiapsiagaan-bencana-jelang-lebaran-2026)
- [IND ESMS Implementation Roadmap — data DIBI 2015–2025](https://fiskal.kemenkeu.go.id/parb/wp-content/uploads/2026/01/IND-ESMS-Implementation-Roadmap.pdf)
- [SILANA Pasaman Barat — jurnal MASALIQ](https://ejournal.yasin-alsys.org/masaliq/article/view/13160)
- [BPBD Sumbar: 9.765 KK terdampak banjir/longsor, Des 2026](https://www.metrotvnews.com/read/kewCWleV-bpbd-sumbar-9-765-kk-terdampak-banjir-dan-longsor-3-meninggal)
- [Banjir bandang terjang Padang tanpa peringatan — sirene tak berbunyi](https://www.metrotvnews.com/play/b2lCXBVp-banjir-bandang-terjang-padang-tanpa-peringatan)
- [Ombudsman RI: rekomendasi satu data kebencanaan konsisten & terverifikasi](https://ombudsman.go.id/news/download/pwkmedia--ori-saran-penetapan-satu-data-kebencanaan-konsisten-dan-terverifikasi)
- [Ombudsman RI soroti ketidaksinkronan informasi & lambatnya pemulihan layanan dasar](https://ombudsman.go.id/news/r/ombudsman-ri-soroti-ketidaksinkronan-informasi-dan-lambatnya-pemulihan-layanan-dasar-dalam-respons-bencana)
- [Peraturan BNPB No. 7 Tahun 2025 — Desa dan Kelurahan Tangguh Bencana](https://peraturan.bpk.go.id/Details/349149/peraturan-bnpb-no-7-tahun-2025)
- [Permendagri No. 18 Tahun 2025](https://peraturan.bpk.go.id/Download/403881/Permendagri%20No.%2018%20Tahun%202025.pdf)
- [Contoh struktur Pusdalops-PB — Perbup Kutai Kartanegara](https://ppid.kukarkab.go.id/download/berkala/3575)
- [PP 21 Tahun 2008 tentang Penyelenggaraan Penanggulangan Bencana — BPBD sebagai badan pemerintah daerah](https://jdih.esdm.go.id/storage/document/PP%2021%202008.pdf)
- [Perbup Barito Utara No. 40 Tahun 2022 — BPBD sebagai Perangkat Daerah, bertanggung jawab kepada Bupati](https://peraturan.bpk.go.id/Download/224400/Perbup%20Barito%20Utara%20No.40%20Tahun%202022%20ttg%20Kedudukan,%20Susunan%20Organisasi,%20Tugas%20dan%20Fungsi%20serta%20Tata%20Kerja%20Badan%20Penanggulangan%20Bencana%20Daerah.pdf)
