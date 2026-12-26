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

## 3. Alur pelaporan di tingkat desa: siapa melapor, siapa konsolidasi, siapa kirim ke kabupaten

**Catatan metodologi**: Tidak ditemukan satu SOP/regulasi tunggal yang merinci alur ini end-to-end secara eksplisit dan bisa dibaca penuh. Tiga sumber primer yang paling relevan gagal diakses: Kepmen Desa PDTT No. 71/2021 (*Panduan Penanganan Bencana di Desa* — domain `jdih.kemendesa.go.id` menolak koneksi), Perbup Katingan No. 19/2020 tentang Satgas Kebencanaan Kelurahan dan Desa (berhasil diunduh tapi berupa **hasil pindai tanpa lapisan teks OCR**, tidak terbaca), dan SOP Menerima Informasi Bencana Kab. Sabu Raijua (akses ditolak, HTTP 403). Sintesis di bawah ini disusun dari sumber sekunder (berita, jurnal akademik, cuplikan mesin pencari) — **perlu divalidasi langsung ke BPBD/desa** sebelum dijadikan dasar desain final.

### Pelaporan individu warga → siapa yang pertama menerima
- **RT (Ketua RT)** adalah simpul pertama secara praktik — paling dekat dengan warga, biasanya menerima laporan lisan/telepon/grup WhatsApp RT-RW terlebih dahulu, sebelum informasi direkap naik ke RW lalu ke desa/kelurahan.
- **Satlinmas (Satuan Perlindungan Masyarakat)** — dibentuk oleh Kepala Desa/Lurah melalui **Keputusan Kepala Desa**; salah satu tugas pokoknya adalah **membantu penanggulangan bencana alam**, termasuk pendataan, pelaporan, dan penanganan awal di lapangan. Contoh struktur (materi Satpol PP Karangasem): dipimpin Kepala Satlinmas, terbagi jadi regu penyelamatan & evakuasi, regu pengamanan, regu dapur umum.
- **Satgas Destana** (untuk desa yang sudah berstatus Desa Tangguh Bencana) — anggotanya dilatih mengenai "alur pelaporan darurat" dan keterampilan penanganan gawat darurat dasar (PPGD), sebagai bagian dari peran respons darurat Destana (bukan hanya pelatihan/simulasi/pemetaan risiko).
- **Babinsa (TNI)** dan **Bhabinkamtibmas (Polri)** — aparat keamanan tingkat desa yang juga kerap terlibat dalam respons bencana, tapi ada temuan (kasus banjir Jakarta Timur) bahwa pembagian peran dengan Satlinmas bisa tumpang tindih/membingungkan di lapangan — belum tentu merupakan jalur pelaporan resmi yang baku.

### Konsolidasi di tingkat desa
- Pola umum: **RT → RW → Desa/Kelurahan**, bertahap dan berjenjang ("RT merekap dan meneruskannya ke RW, lalu naik ke kelurahan atau desa, kecamatan, hingga tingkat yang lebih tinggi").
- Secara kelembagaan, **Satlinmas/Satgas Destana** — yang berada di bawah otoritas Kepala Desa — tampaknya menjadi titik konsolidasi data/laporan lapangan sebelum diteruskan.
- Contoh praktik lapangan (laporan harian Pusdalops BNPB, kasus Pegunungan Bintang): "Pendataan (Asesmen Awal) Oleh Aparat wilayah terdampak" dilakukan oleh **aparat kampung/desa** terlebih dahulu, baru kemudian BPBD kabupaten berkoordinasi.

### Siapa yang paling mungkin mengirim laporan ke kabupaten
- **Kepala Desa** tampak sebagai pihak yang secara de facto bertindak sebagai pelapor awal/penanggung jawab administratif ke level kecamatan (Camat) — konsisten dengan posisinya sebagai "pejabat pemerintah desa yang mempunyai wewenang, tugas, dan kewajiban menyelenggarakan rumah tangga desanya."
- **Camat** muncul berulang kali sebagai simpul koordinasi praktis (contoh: BPBD turun ke lokasi bersama Camat, Kapolsek, Danramil) — tapi **belum terkonfirmasi dari regulasi** apakah laporan desa **wajib** melalui Camat lebih dulu, atau bisa langsung ke BPBD kabupaten/Pusdalops-PB.
- **BPBD Kabupaten/Kota** secara formal berstatus **"Produsen Data"** bencana daerah (istilah dari juklak standar data BNPB) — artinya BPBD kabupaten adalah pemilik/pengolah resmi data kejadian bencana di wilayahnya, sumber datanya bisa dari desa, kecamatan, instansi lain, maupun verifikasi lapangan sendiri.
- Contoh pola operasional di posko (dari cuplikan SOP kabupaten lain, belum terverifikasi penuh): petugas posko menerima laporan lisan/telepon, mencatatnya, lalu membuat laporan resmi yang ditujukan kepada **Kalak BPBD** — menunjukkan bahwa secara teknis, siapa pun bisa jadi pelapor awal (termasuk langsung dari desa), tapi tetap melalui proses pencatatan & verifikasi posko sebelum jadi laporan resmi.

### Implikasi untuk desain alur OpenSID → OpenKab
1. **Siapa di desa yang "posting" dari OpenSID** kemungkinan paling realistis adalah **operator desa/Kepala Desa/Sekdes** (pengguna OpenSID yang sudah ada), bukan warga individu langsung — warga melapor secara informal ke RT/Satlinmas/Satgas dulu, baru pihak yang berwenang di desa (dengan akses OpenSID) yang memasukkan laporan terverifikasi.
2. Perlu didesain apakah laporan desa **langsung** ke BPBD kabupaten (melewati kecamatan secara digital, meski Camat tetap dapat dilibatkan/di-cc secara informasi) — ini konsisten dengan temuan Ombudsman yang justru ingin memotong hambatan birokrasi berjenjang yang memperlambat respons.
3. Penerima notifikasi paling tepat secara organisasi tetap **Pusdalops-PB** (lihat bagian 2) sebagai "posko" yang mencatat & meneruskan ke Kalak BPBD — bukan Kalak BPBD langsung.
4. **Gap yang masih harus divalidasi langsung ke lapangan/BPBD**: apakah ada kewajiban format baku (mis. mengikuti Perka BNPB 8/2011 tentang Standardisasi Data Kebencanaan), berapa lama batas waktu pelaporan dianggap "tepat waktu", dan apakah Camat punya hak veto/validasi sebelum data desa dianggap sah di level kabupaten.

## 4. Instansi kabupaten lain yang juga membutuhkan informasi (selain BPBD/Pusdalops-PB)

Respons bencana di tingkat kabupaten berjalan lewat **Pos Komando Penanganan Darurat Bencana (Posko PDB)** multi-instansi, bukan BPBD sendirian (dasar: Perka BNPB No. 14/2010 tentang Pedoman Pembentukan Pos Komando Tanggap Darurat Bencana, direvisi lewat Peraturan BNPB No. 1777/2016). Komposisi persis bervariasi per Perbup/SK kabupaten — tidak ditemukan satu daftar keanggotaan standar nasional — tapi inti yang konsisten muncul di beberapa contoh daerah (Bengkayang, Jawa Tengah, Pontianak):

- **Dinas Sosial (Dinsos)** — pemilik data korban (tervalidasi *by name by address*), mengoordinasikan **Tagana** (Taruna Siaga Bencana — secara struktural di bawah Kementerian Sosial, tapi pembinaan harian dilakukan Dinsos kabupaten/kota) untuk penyaluran bantuan, dapur umum, dan logistik.
- **Dinas Kesehatan** — data korban luka/medis, penempatan pos kesehatan, risiko kesehatan pascabencana (mis. wabah, air bersih).
- **Dinas PU/PUPR (Pekerjaan Umum dan Penataan Ruang)** — asesmen kerusakan infrastruktur, status akses jalan/jembatan. **Ini persis titik di mana Ombudsman menemukan data PU dan BPBD tidak sinkron** soal status "terisolasi" saat banjir Sumbar — argumen kuat untuk satu sumber data bersama, bukan pelaporan paralel.
- **Satpol PP** — ketertiban umum/penegakan evakuasi; juga membina Satlinmas secara administratif di level kabupaten.
- **Dinas Kominfo** — muncul sebagai anggota Posko di contoh struktur Bengkayang; kemungkinan bertanggung jawab atas komunikasi publik/rilis pers — relevan jika dashboard OpenKab juga ditujukan untuk informasi publik, bukan hanya internal instansi.
- **Kodim (TNI)** dan **Polres (Polri)** — keamanan, personel evakuasi/SAR; konsisten muncul di hampir semua contoh Posko.
- **PMI (Palang Merah Indonesia)** — bukan OPD pemerintah, tapi hampir selalu anggota Posko; evakuasi dan bantuan medis/darah.
- **Sekda/Bupati** — bukan "konsumen informasi" biasa, melainkan otoritas keputusan: **Bupati menetapkan status darurat bencana** (siaga darurat/tanggap darurat/transisi pemulihan) berdasarkan rekomendasi BPBD dan hasil kaji cepat, serta dapat menunjuk Komandan Penanganan Darurat atas usul Kepala BPBD.
- **Utilitas (PLN, PDAM)** — muncul di contoh lapangan (BPBD bersama Camat, Kapolsek, Danramil, PLN UP3 di Pinrang) sebagai partisipan praktis Posko untuk pemulihan listrik/air, meski belum terkonfirmasi sebagai anggota tetap secara hukum di semua daerah.

**Implikasi untuk desain**: dashboard/alur notifikasi OpenKab sebaiknya tidak dirancang BPBD-sentris saja. Agar benar-benar menjawab keluhan Ombudsman soal "satu data kebencanaan", laporan desa yang sama kemungkinan perlu terlihat juga oleh **Dinas Sosial** (untuk keputusan bantuan) dan **Dinas PU** (untuk status akses) — minimal, selain diteruskan ke Pusdalops-PB. Perlu didesain model akses/visibilitas lintas OPD (mis. peran "pembaca" lintas dinas di OpenKab), bukan satu saluran notifikasi tunggal ke BPBD.

## 5. Peran kecamatan dalam alur informasi bencana

Camat **bukan sekadar simpul relay** — punya kewenangan formal, meski terbatas pada koordinasi/informasi, bukan keputusan.

- **Camat** — tugasnya diatur lewat **SPM (Standar Pelayanan Minimal) sub-urusan Bencana** dan program Kemendagri **Kencana (Kecamatan Tangguh Bencana)** — mirip Destana tapi di level kecamatan. Tugas eksplisit: komunikasi & penyediaan informasi/edukasi bagi warga, perencanaan penanggulangan bencana, pelatihan/mitigasi, dan gladi kesiapsiagaan. Ada pembagian peran & kewenangan yang diatur secara eksplisit antara **BPBD dan Kecamatan** — artinya kecamatan tidak dimaksudkan untuk dilewati begitu saja.
- **Keterbatasan penting**: kajian Bappenas menemukan forum koordinasi tingkat kecamatan umumnya **hanya sebatas pertukaran informasi**, tanpa kewenangan mengambil keputusan untuk tindakan kolektif. Jadi menginformasikan Camat penting untuk kesadaran situasi, tapi kemungkinan tidak bisa menggantikan laporan yang juga sampai ke BPBD/Pusdalops-PB untuk keputusan respons.
- **Kasi Trantib Kecamatan** (Kepala Seksi Ketentraman dan Ketertiban) — disebut eksplisit sebagai salah satu unsur lintas sektor yang dilibatkan dalam peningkatan kapasitas **Tim Reaksi Cepat (TRC)** bersama TNI, Polri, OPD, dan PMI (contoh BPBD Batang) — tampaknya inilah pejabat kecamatan yang terlibat di sisi operasional/lapangan, berbeda dari peran perencanaan/koordinasi Camat.
- **Koramil (TNI)** — padanan Kodim di level kecamatan. Studi kasus Kodim 0613/Ciamis menyebut penggelaran penuh Koramil dan Babinsa hingga ke pelosok desa berfungsi sebagai "mata dan telinga" pengambil keputusan — kemungkinan jadi kanal informasi informal yang paralel dan sering lebih cepat dibanding jalur resmi Kepala Desa → Camat.
- **Polsek (Polri)** — padanan Polres di level kecamatan; muncul mendampingi Koramil dalam koordinasi lapangan, tapi tidak ditemukan sumber yang merinci tugas pelaporan bencana secara spesifik di luar dukungan keamanan/evakuasi umum.
- **Puskesmas** — titik layanan dasar pemerintah di level kecamatan; perannya dalam pelaporan bencana secara spesifik **belum terkonfirmasi dari sumber** — ini inferensi masuk akal (karena menangani data korban/medis), bukan temuan langsung.
- **TRC (Tim Reaksi Cepat)** — perlu dicatat meski ini sebenarnya aset BPBD kabupaten (bukan badan tetap kecamatan): tiga tugasnya adalah (a) pengkajian cepat situasi & kebutuhan darurat, (b) bantuan penanganan awal kedaruratan, dan (c) **pelaporan dan penyampaian informasi**. Satu SOP (BPBD Lima Puluh Kota) mencantumkan "pertemuan dengan pejabat Kecamatan/Nagari di daerah bencana" sebagai bagian proses lapangan TRC — artinya kantor Camat terlibat langsung secara operasional saat TRC turun, bukan hanya diberi tahu belakangan.
- **Sekcam** — tidak ditemukan sumber yang mengonfirmasi peran spesifik dalam penanggulangan bencana; kemungkinan besar hanya dukungan administratif ke Camat.

**Implikasi untuk desain**: kecamatan sebaiknya diberi tahu **secara paralel** dengan BPBD/Pusdalops-PB, bukan sebagai perantara wajib yang harus dilewati — konsisten dengan temuan di bagian 3 bahwa laporan desa idealnya tidak terhambat menunggu persetujuan Camat sebelum sampai ke BPBD. Camat tetap perlu visibilitas (untuk SPM & koordinasi kecamatan), dan Kasi Trantib kemungkinan jadi titik kontak operasional kecamatan yang relevan untuk TRC/respons lapangan.

## 6. Pertanyaan terbuka untuk langkah berikutnya
1. Apakah BPBD kabupaten/kota sasaran (mis. Agam, Pasaman Barat, Tanah Datar) sudah punya sistem (seperti SILANA) yang perlu diintegrasikan, atau kosong sama sekali?
2. Siapa persisnya penanggung jawab di desa yang akan memposting dari OpenSID — dugaan sementara **operator desa/Kepala Desa/Sekdes** yang memverifikasi laporan informal dari RT/Satlinmas/Satgas Destana (lihat bagian 3), tapi belum terkonfirmasi ke regulasi/praktik lapangan langsung.
3. Channel notifikasi apa yang realistis untuk Pusdalops-PB — WhatsApp/SMS gateway, email, atau dashboard yang mereka pantau aktif 24 jam?
4. Apakah ada kewajiban regulasi (mis. turunan Permendagri 18/2025 atau Peraturan BNPB Dana Bersama) yang mengharuskan format/standar data tertentu agar laporan desa "sah" secara administratif untuk pencairan bantuan?
5. Perlu konfirmasi langsung ke BPBD Sumbar/kabupaten terkait, karena sebagian besar temuan di atas berasal dari skripsi/jurnal akademik (SILANA, SI-GABAN, app Marapi), bukan dokumentasi resmi BPBD yang menyatakan sistem itu benar-benar dipakai operasional saat ini.
6. Tiga sumber primer tentang alur pelaporan desa gagal diakses (lihat catatan metodologi bagian 3): Kepmen Desa PDTT No. 71/2021, Perbup Katingan No. 19/2020, SOP Sabu Raijua. Perlu diperoleh ulang (mis. salinan OCR, portal JDIH alternatif, atau unggahan manual) untuk memvalidasi apakah Kepala Desa memang wajib jadi pelapor resmi, atau apakah Camat punya peran wajib sebagai perantara.
7. Apakah ada format standar laporan bencana nasional (Perka BNPB No. 8 Tahun 2011 tentang Standardisasi Data Kebencanaan) yang perlu diikuti struktur datanya agar laporan OpenSID kompatibel dengan ekspektasi BPBD/DIBI.
8. Perlu konfirmasi langsung ke kabupaten sasaran: siapa saja anggota Posko PDB setempat (lihat bagian 4) secara pasti — komposisinya ditetapkan per Perbup/SK kabupaten, belum ditemukan daftar standar nasional — dan apakah Dinas Sosial/Dinas PU memang perlu akses langsung ke laporan OpenKab, atau cukup diteruskan manual oleh Pusdalops-PB.
9. Apakah kecamatan sasaran sudah menjalankan program **Kencana (Kecamatan Tangguh Bencana)** — jika ya, siapa di kecamatan itu yang jadi kontak person untuk SPM sub-urusan Bencana, dan apakah Kasi Trantib memang unit yang tepat untuk notifikasi operasional (bukan Camat langsung).

## Sumber
- [BNPB perkuat kesiapsiagaan jelang Lebaran 2026 — InaRISK terintegrasi BMKG/Basarnas/CCTV](https://www.metrotvnews.com/read/kewCjlYE-bnpb-perkuat-kesiapsiagaan-bencana-jelang-lebaran-2026)
- [IND ESMS Implementation Roadmap — data DIBI 2015–2025](https://fiskal.kemenkeu.go.id/parb/wp-content/uploads/2026/01/IND-ESMS-Implementation-Roadmap.pdf)
- [SILANA Pasaman Barat — jurnal MASALIQ](https://ejournal.yasin-alsys.org/masaliq/article/view/13160)
- [BPBD Sumbar: 9.765 KK terdampak banjir/longsor, Des 2026](https://www.metrotvnews.com/read/kewCWleV-bpbd-sumbar-9-765-kk-terdampak-banjir-dan-longsor-3-meninggal)
- [Banjir bandang terjang Padang tanpa peringatan — sirene tak berbunyi](https://www.metrotvnews.com/play/b2lCXBVp-banjir-bandang-terjang-padang-tanpa-peringatan)
- [Ombudsman RI: rekomendasi satu data kebencanaan konsisten & terverifikasi](https://ombudsman.go.id/news/download/pwkmedia--ori-saran-penetapan-satu-data-kebencanaan-konsisten-dan-terverifikasi)
- [Ombudsman RI soroti ketidaksinkronan informasi & lambatnya pemulihan layanan dasar](https://ombudsman.go.id/news/r/ombudsman-ri-soroti-ketidaksinkronan-informasi-dan-lambatnya-pemulihan-layanan-dasar-dalam-respons-bencana)
- [Satlinmas dibentuk Kepala Desa, tugas bantu penanggulangan bencana — materi PKP IV POLPP Karangasem](https://satpolpp.karangasemkab.go.id/wp-content/uploads/2024/07/Materi-PKP-IV-POLPP.pdf)
- [Peran Linmas dalam tanggap bencana — infopublik.id](https://infopublik.id/kategori/nusantara/996490/jadi-garda-terdepan-ketertiban-desa-anggota-linmas-dibekali-mitigasi-bencana-dan-keamanan)
- [Pengukuhan Satgas Destana Jember — pelatihan alur pelaporan darurat & PPGD](https://pojoksatu.id/jatim/tak-sekadar-seremoni-pengukuhan-anggota-destana-zona-1-di-gumukmas-jember-digembleng-praktik-ppgd-dan-pelaporan-darurat)
- [Peran Babinsa dalam penanganan banjir Jakarta Timur — tumpang tindih peran](https://scitepress.org/PublishedPapers/2019/100347/pdf/index.html)
- [Juklak Standar Data Kejadian dan Dampak Bencana — BPBD kabupaten/kota sebagai Produsen Data](https://indonesia.unfpa.org/sites/default/files/pub-pdf/juklak_standar_data_kejadian_dan_dampak_bencana.pdf)
- [Laporan Harian Pusdalops BNPB — contoh asesmen awal oleh aparat kampung/desa](https://pusdalops.bnpb.go.id/wp-content/uploads/2024/05/Laporan-Harian-PUSDALOPS-01052024.docx.pdf)
- [Kepmen Desa PDTT No. 71 Tahun 2021 tentang Panduan Penanganan Bencana di Desa (sumber gagal diakses, dicatat untuk ditelusuri ulang)](https://jdih.kemendesa.go.id/public/documents//8d2ea3b3-8a46-4ce6-8142-4cce1ff59d54Kepmen_No_71_Tahun_2021_Panduan_Penanganan_Bencana_di_Desa.pdf)
- [Perbup Katingan No. 19 Tahun 2020 — Satgas Kebencanaan Kelurahan dan Desa (PDF hasil pindai tanpa OCR, belum terbaca)](https://peraturan.bpk.go.id/Download/182498/Perbup%20Katingan%20No.19%20Tahun%202020%20ttg%20Petunjuk%20Teknis%20Pelaksanaan%20Pengelolaan%20Operasional%20Satuan%20Tugas%20Kebencanaan%20Kelurahan%20dan%20Desa%20Di%20Kab.%20Katingan.pdf)
- [Peraturan BNPB No. 7 Tahun 2025 — Desa dan Kelurahan Tangguh Bencana](https://peraturan.bpk.go.id/Details/349149/peraturan-bnpb-no-7-tahun-2025)
- [Permendagri No. 18 Tahun 2025](https://peraturan.bpk.go.id/Download/403881/Permendagri%20No.%2018%20Tahun%202025.pdf)
- [Contoh struktur Pusdalops-PB — Perbup Kutai Kartanegara](https://ppid.kukarkab.go.id/download/berkala/3575)
- [Bengkayang BPBD Posko decision letter — heading, keanggotaan belum terbaca penuh dari cuplikan](https://ppid.kemendagri.go.id/storage/dokumen/J640OdY3n5aTEOL6l8gIC2hrq5YGxFj1cuPmmkKq.pdf)
- [Peraturan BNPB No. 1777/2016 — revisi pedoman Pos Komando Tanggap Darurat Bencana](https://peraturan.go.id/files/bn1777-2016.pdf)
- [BPBD Pontianak — struktur Posko PDB, Pos Lapangan, Pos Pendukung, Pos Pendamping](https://bpbd.pontianak.go.id/storage/documents/July2023/ykTGBF9iG9lUNiAKZJNk.pdf)
- [Mekanisme Penetapan Status Keadaan Darurat Bencana — BPK Yogyakarta](https://yogyakarta.bpk.go.id/wp-content/uploads/2025/01/1.-Mekanisme-Penetapan-Status-Keadaan-Darurat-Bencana_Net.pdf)
- [Kedudukan Tagana di bawah Kemensos, pembinaan oleh Dinsos daerah](https://www.peraturan.go.id/files/bn1220-2012.pdf)
- [Pedoman Manajemen Logistik Tagana Dinas Sosial Kab. Bantul](https://sosial.bantulkab.go.id/storage/sosial/menu/221/Pedoman-Manajemen-Logistik-dan-Peralatan-Penanggulangan-Bencana-Tagana-Dinas-Sosial-Kabupaten-Bantul.pdf)
- [PP 21 Tahun 2008 tentang Penyelenggaraan Penanggulangan Bencana — BPBD sebagai badan pemerintah daerah](https://jdih.esdm.go.id/storage/document/PP%2021%202008.pdf)
- [Perbup Barito Utara No. 40 Tahun 2022 — BPBD sebagai Perangkat Daerah, bertanggung jawab kepada Bupati](https://peraturan.bpk.go.id/Download/224400/Perbup%20Barito%20Utara%20No.40%20Tahun%202022%20ttg%20Kedudukan,%20Susunan%20Organisasi,%20Tugas%20dan%20Fungsi%20serta%20Tata%20Kerja%20Badan%20Penanggulangan%20Bencana%20Daerah.pdf)
- [Sinergi Program Kencana, Kecamatan Tangguh Bencana Berbasis Komunitas](https://kemenkopmk.go.id/node/4161)
- [Coordination Function of the Camat in Disaster Management, Sinjai](https://ojs.unm.ac.id/UDR/article/view/32145/0)
- [The Role of Subdistrict Head (Camat) in Earthquake Disaster Management — Garut](https://jurnal.unpad.ac.id/cosmogov/article/view/59863)
- [Bimtek Kecamatan Tangguh Bencana — Ditjen Bina Adwil perkuat peran camat](https://infopublik.id/kategori/nasional-politik-hukum/873424/bimtek-kecamatan-tangguh-bencana-ditjen-bina-adwil-perkuat-peran-camat)
- [Bappenas Sikompak — forum koordinasi kecamatan hanya pertukaran informasi](https://sikompak.bappenas.go.id/storage/app/uploads/public/624/f6f/eba/624f6febab857027006361.pdf)
- [Perbup Bintan No. 81/2022 — tugas TRC: kaji cepat, bantuan awal, pelaporan](https://peraturan.bpk.go.id/Download/306308/Perbup%20Bintan%20No%2081%20Tahun%202022.pdf)
- [BPBD Batang — peningkatan kapasitas TRC melibatkan Kasi Trantib Kecamatan, TNI, Polri, PMI](https://infopublik.id/kategori/nusantara/986100/bpbd-batang-gelar-peningkatan-kapasitas-tim-reaksi-cepat-penanggulangan-bencana)
- [SK SOP TRC BPBD Lima Puluh Kota — pertemuan dengan pejabat Kecamatan/Nagari](https://bpbd.limapuluhkotakab.go.id/downloadppid/SK_SOP_TRC_BPBD_50_KOTA_ok.pdf)
