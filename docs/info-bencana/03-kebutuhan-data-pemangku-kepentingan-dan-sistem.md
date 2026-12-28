# Kebutuhan Data: Pemangku Kepentingan dan Sistem dalam Alur Informasi Bencana

**Tanggal**: 2026-12-28
**Status**: Draft riset data (pra-spec) — lanjutan dari [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md) (siapa saja pemangku kepentingannya) dan [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md) (bagaimana sistem-sistem terhubung).
**Konteks**: Dokumen 02 menyisakan beberapa pertanyaan desain terbuka — terutama soal taksonomi jenis/keparahan bencana (bagian 4, poin 3) dan skema field entitas "Laporan Bencana" (bagian 5). Dokumen ini menjawabnya dengan riset ke **standar data kebencanaan resmi BNPB** yang sudah ada, alih-alih merancang skema dari nol: untuk setiap pemangku kepentingan dan setiap sistem/aplikasi target, data apa saja yang mereka butuhkan untuk diisi, dibaca, atau diteruskan.

**Temuan paling penting**: BNPB **sudah punya** standar data kejadian & dampak bencana yang matang, dipakai secara resmi oleh BPBD seluruh Indonesia selama lebih dari satu dekade (Perka BNPB No. 8/2011), dan baru-baru ini diperbarui mengikuti kebijakan **Satu Data Indonesia** (Peraturan BNPB No. 1/2023 tentang Satu Data Bencana). Ini berarti skema "Laporan Bencana" untuk OpenSID→OpenKab **sebaiknya tidak dirancang dari nol** — ia bisa (dan untuk kompatibilitas jangka panjang dengan DIBI, *sebaiknya*) menjadi superset/subset dari field yang sudah dibakukan BNPB, dengan lapisan metadata lifecycle (status verifikasi, siapa-mengisi-apa) yang memang genuinely baru dan perlu dirancang OpenKab sendiri.

---

## Ringkasan Eksekutif

**Fokus dokumen ini**: data yang dibutuhkan untuk **pelaporan kejadian bencana secara langsung/real-time** — dari warga/desa melapor, diverifikasi, sampai diteruskan ke dan ditindaklanjuti BPBD kabupaten. Ini kategori "Data saat tanggap darurat" di bagian 1 (8 sub-kategori resmi BNPB), dan inilah yang jadi prioritas desain `LaporanBencanaApiService` serta usulan skema di bagian 5.

**Yang sengaja dijadikan pertimbangan sekunder** — dibahas untuk kelengkapan peta kebutuhan data, bukan untuk didesain/diimplementasikan di iterasi pertama:
- **Data pra-bencana** (profil kerentanan desa, Form PD di bagian 2.1) dan **data pasca-bencana** (rehabilitasi-rekonstruksi, Jitupasna di bagian 2.3) — kedua fase ini beroperasi pada skala waktu yang jauh lebih lambat (minggu/bulan, bukan jam/hari) dan melibatkan proses/tim yang berbeda dari alur pelaporan kejadian.
- **Pelaporan turunan terkait pendanaan/pembiayaan penanganan bencana** — termasuk laporan pertanggungjawaban Dana Desa ke Bupati/Kemendesa PDTT (bagian 2.4), kategori "Data Pembiayaan Penanggulangan Bencana" (bagian 1), dan taksiran kerugian Rp per kategori kerusakan (bagian 2.2 poin 4–7). Data ini **administratif/akuntabilitas**, bukan data yang dibutuhkan untuk mengetahui *bahwa* sebuah kejadian sedang terjadi dan *apa* yang dibutuhkan saat itu — itulah yang jadi tujuan utama fitur ini. Field-field ini tetap didokumentasikan (karena satu laporan kejadian bisa memicu keduanya) tapi tidak perlu menjadi bagian dari MVP skema "Laporan Bencana".

**Implikasi untuk membaca dokumen ini**: bagian 1.1–1.3 (taksonomi, KIB, ambang batas), 2.2 poin 1–3 (identitas kejadian, kebutuhan, data korban), 2.2b (instrumen kaji cepat), dan baris-baris "wajib sejak tahap `baru`/`diverifikasi`/`diteruskan`" di tabel sintesis bagian 5 adalah inti yang paling relevan untuk implementasi awal. Bagian 2.1, 2.3, 2.4, dan baris "Taksiran kerugian Rp"/"Pertanggungjawaban Dana Desa" di bagian 5 boleh dianggap referensi untuk fase lanjutan.

---

## 0. Cara membaca dokumen ini

- Bagian 1.0 mendefinisikan **siklus penanggulangan bencana** (tiga tahap resmi UU 24/2007) — baca ini dulu, karena seluruh bagian 1–3 mengikuti pembagian tahapnya.
- Bagian 1–2 merangkum **kerangka data resmi BNPB** (bukan hasil rancangan kami) — ini baseline yang menjawab pertanyaan taksonomi di 02 bagian 4.
- Bagian 3 memetakan **kebutuhan data per pemangku kepentingan** (manusia/jabatan) — melanjutkan daftar pemangku kepentingan di 01.
- Bagian 4 memetakan **kebutuhan data per sistem/aplikasi** (OpenSID, OpenKab, PetaBencana.id, dst.) — melanjutkan topologi sistem di 02 bagian 1.
- Bagian 5 mensintesis keduanya jadi **usulan skema field "Laporan Bencana"** — ini draft awal untuk `LaporanBencanaApiService`, bukan keputusan final.
- Bagian 6 mencatat gap dan pertanyaan yang masih perlu divalidasi ke BPBD/BNPB langsung.

---

## 1. Kerangka data resmi BNPB: empat kategori sepanjang siklus bencana

### 1.0 Siklus Penanggulangan Bencana: definisi dan tahapan (UU Nomor 24 Tahun 2007)

Dasar hukum: **UU Nomor 24 Tahun 2007 tentang Penanggulangan Bencana**, Pasal 33, menetapkan bahwa penyelenggaraan penanggulangan bencana terdiri atas **3 (tiga) tahap**: (a) prabencana, (b) saat tanggap darurat, (c) pascabencana. Seluruh kerangka data BNPB di bagian ini (empat kategori di bawah), formulir resmi di bagian 2, dan kebutuhan data per pemangku kepentingan di bagian 3 mengikuti pembagian tahap ini — jadi penting dipahami dulu sebelum masuk ke detail data.

| Tahap (Pasal 33) | Sub-tahap / kegiatan | Dasar pasal | Siapa menetapkan/berwenang |
|---|---|---|---|
| **a. Prabencana** — situasi tidak terjadi bencana | Perencanaan penanggulangan bencana · pengurangan risiko bencana · pencegahan · pemaduan dalam perencanaan pembangunan · persyaratan analisis risiko bencana · penegakan tata ruang · pendidikan & pelatihan · standar teknis | Pasal 34–43 | Pemerintah/pemda sesuai kewenangan; dikoordinasikan Badan (BNPB/BPBD) |
| **a. Prabencana** — situasi ada potensi bencana | Kesiapsiagaan · peringatan dini · mitigasi bencana | Pasal 34, 44–47 | idem |
| **b. Saat tanggap darurat** | Pengkajian cepat (lokasi, jumlah korban, kerusakan prasarana, gangguan pelayanan, sumber daya) · **penentuan status keadaan darurat bencana** · penyelamatan & evakuasi korban · pemenuhan kebutuhan dasar (air/pangan/sandang/kesehatan/psikososial/hunian) · perlindungan kelompok rentan · pemulihan segera prasarana/sarana vital | Pasal 48–56 | Penentuan status darurat: skala nasional oleh **Presiden**, provinsi oleh **Gubernur**, kabupaten/kota oleh **Bupati/Wali Kota** (Pasal 51) — dasar hukum nasional dari temuan konkret di bagian 6 poin 6 (Perda Pasaman Barat Pasal 28: BPBD menyampaikan laporan kondisi bencana, Bupati menetapkan status) |
| **c. Pascabencana** | Rehabilitasi · rekonstruksi | Pasal 33 huruf c, Pasal 57 dst. | Pemerintah/pemda, dikoordinasikan Badan |

**Implikasi untuk skop fitur ini** (lihat Ringkasan Eksekutif): `LaporanBencanaApiService` berada di tahap **(b) saat tanggap darurat** — tepatnya tiga kegiatan pertamanya (pengkajian cepat, penentuan status, penyelamatan/evakuasi) yang paling real-time dan paling bergantung pada alur pelaporan warga→desa→BPBD yang cepat (bagian 3.1–3.5). Tahap (a) prabencana (Form PD, bagian 2.1) dan (c) pascabencana (Jitupasna, bagian 2.3) tetap didokumentasikan secara lengkap karena BNPB mewajibkan datanya sepanjang siklus (bagian 1 di bawah), tapi beroperasi pada skala waktu mingguan/bulanan dan melibatkan tim/proses berbeda — konsisten dengan keputusan skop sekunder di Ringkasan Eksekutif.

**Granularitas lebih halus di level operasional kabupaten.** UU 24/2007 sendiri hanya mengenal satu tahap "saat tanggap darurat" yang utuh, tapi praktik kabupaten/kota yang divalidasi (bagian 6 poin 6) membaginya jadi beberapa **sub-status berurutan**, masing-masing ditetapkan terpisah oleh Bupati: **siaga darurat → tanggap darurat → transisi darurat ke pemulihan**. Implikasi desain: field status darurat di skema "Laporan Bencana" (bagian 5) sebaiknya mengakomodasi ketiga sub-status ini, bukan sekadar boolean "darurat/tidak darurat".

**Varian penamaan di level desa.** Kepmen Desa PDTT No. 71/2021 (bagian 2.4) memakai siklus yang substansinya sama tapi dikelompokkan ulang untuk konteks desa: **pencegahan & mitigasi → kesiapsiagaan → tanggap darurat → rehabilitasi & rekonstruksi** — menggabungkan sub-tahap prabencana UU 24/2007 menjadi satu fase "pencegahan & mitigasi," tanpa mengubah urutan atau makna tahapannya.

**Kelompok rentan** yang diberi prioritas perlindungan selama tanggap darurat (Pasal 55) didefinisikan UU 24/2007 sebagai 4 kategori dasar: bayi/balita/anak-anak · ibu hamil/menyusui · penyandang disabilitas · lansia. Ini basis hukum paling dasar dari granularitas kelompok rentan yang kemudian diperdalam bertingkat oleh Kepmen Desa 71/2021 dan Juklak BNPB No. 9/2023 — lihat bagian 6 poin 4 untuk detail dan status gap-nya.

#### Diagram: siklus bencana dan pemetaan pengumpulan data

Dipecah jadi dua diagram terpisah (bukan satu diagram bersarang) supaya masing-masing tetap terbaca jelas saat di-zoom.

**1) Peta tiga tahap** — ringkasan visual tahap 1.0, formulir resmi mana (bagian 2) berlaku di tahap mana:

```mermaid
flowchart LR
    classDef scope fill:#fff3cd,stroke:#d39e00,stroke-width:3px,color:#000;
    classDef secondary fill:#e7f3ff,stroke:#4a90d9,stroke-width:2px,color:#000;

    A["(a) PRABENCANA<br/>Form PD — Profil Daerah<br/>Perka BNPB 8/2011 · bagian 2.1<br/>sekunder"]:::secondary
    B["(b) SAAT TANGGAP DARURAT<br/>Formulir Data Kejadian & Dampak (2.2)<br/>+ Kaji Cepat (2.2b)<br/>FOKUS UTAMA FITUR INI · bagian 3.1–3.7"]:::scope
    C["(c) PASCABENCANA<br/>Jitupasna/PDNA<br/>Perka BNPB 15/2011 · bagian 2.3<br/>sekunder"]:::secondary

    A --> B --> C
```

**2) Rantai aktor di tahap tanggap darurat** — siapa mengisi/memverifikasi data apa, dari laporan warga sampai penetapan status oleh Bupati (bagian 3.1–3.7), plus jalur paralel Dana Desa (bagian 2.4):

```mermaid
flowchart TB
    classDef scope fill:#fff3cd,stroke:#d39e00,stroke-width:2px,color:#000;
    classDef secondary fill:#f1f1f1,stroke:#999,stroke-dasharray: 5 5,color:#000;

    W["Warga melapor<br/>jenis · lokasi · waktu · foto · deskripsi<br/>bagian 3.1"]:::scope
    RT["RT/RW/Satlinmas konsolidasi<br/>rekap per RT/RW<br/>bagian 3.2"]:::scope
    DS["Kepala Desa/operator verifikasi<br/>Formulir Data Kejadian & Dampak (2.2)<br/>data korban, kerusakan, kebutuhan<br/>bagian 3.3"]:::scope
    BP["BPBD/TRC kaji cepat<br/>KIB, taksiran kerugian awal, rekomendasi status<br/>Kaji Cepat (2.2b) · bagian 3.5"]:::scope
    BT["Bupati menetapkan status<br/>siaga → tanggap → transisi pemulihan<br/>Pasal 51 UU 24/2007 · bagian 3.7"]:::scope
    DANA["Jalur paralel: Dana Desa<br/>Musyawarah Desa Khusus<br/>lapor ke Bupati & Kemendesa PDTT<br/>bagian 2.4 · gap #5"]:::secondary

    W --> RT --> DS --> BP --> BT
    DS -.-> DANA
```

**Legenda**: kotak **kuning** = data yang jadi fokus implementasi awal (tahap tanggap darurat, rantai warga→RT/RW→desa→BPBD→Bupati). Kotak **biru** = data resmi BNPB di tahap lain (prabencana/pascabencana) — didokumentasikan lengkap tapi sekunder untuk v1. Kotak **abu-abu putus-putus** = jalur administratif paralel (akuntabilitas Dana Desa), bukan bagian dari laporan kejadian itu sendiri.

**Versi gambar mandiri (PNG, beri judul & penjelasan sendiri)** — untuk dibagikan di luar GitHub (presentasi, chat, media sosial), bukan sekadar bergantung pada rendering mermaid:

![Peta Siklus Penanggulangan Bencana → Pengumpulan Data](../../dokumentasi-lokal/info-bencana/01-peta-siklus-bencana.png)

![Rantai Pelaporan Bencana — Tahap Tanggap Darurat](../../dokumentasi-lokal/info-bencana/02-rantai-pelaporan-tanggap-darurat.png)

Dasar hukum: **Peraturan BNPB Nomor 1 Tahun 2023 tentang Satu Data Bencana** (Pasal 4–5) menetapkan bahwa **Data Bencana** nasional terdiri dari empat kategori besar, masing-masing dengan sub-kategori wajib ("paling sedikit terdiri atas"):

| Kategori (Pasal 4) | Kapan dikumpulkan | Sub-kategori wajib (Pasal 5) |
|---|---|---|
| **Data prabencana** | Saat tidak terjadi bencana / ada potensi | Data ancaman · Data kerentanan · Data kapasitas · Data keterpaparan · Data program & kegiatan pengurangan risiko bencana |
| **Data saat tanggap darurat** | Bersifat sementara ("dinamis"), selama kondisi darurat | Data kejadian bencana · Data kebutuhan · Data akibat terhadap manusia · Data kerusakan & kerugian sosial-ekonomi · Data kerusakan & kerugian prasarana/sarana vital · Data kerusakan & kerugian rumah · Data kerusakan & kerugian pelayanan dasar · Data aset & layanan penanganan kedaruratan |
| **Data pascabencana** | Dari kegiatan rehabilitasi & rekonstruksi | Data dampak manusia · dampak sosial · dampak ekonomi · dampak prasarana/sarana vital · dampak perumahan · dampak pelayanan dasar · dampak warisan budaya · dampak lingkungan · program & kegiatan pemulihan |
| **Data Pembiayaan Penanggulangan Bencana** | Sepanjang siklus | Biaya pencegahan/PRB/mitigasi/kesiapsiagaan · biaya tanggap kedaruratan · biaya pemulihan · biaya pemerintahan umum/pendidikan/riset |

**Implikasi langsung untuk desain OpenSID→OpenKab**: fitur Laporan Bencana yang sedang dirancang **hampir seluruhnya berada di kategori kedua** ("Data saat tanggap darurat") — delapan sub-kategori itulah yang jadi kandidat utama field skema "Laporan Bencana". Kategori pra-bencana (profil kerentanan desa) dan pasca-bencana (Jitupasna/rehab-rekon) relevan untuk *fase lanjutan* fitur ini, bukan untuk MVP pelaporan real-time desa→BPBD. Kategori "Data Pembiayaan" belum ditemukan formulir detailnya di sumber manapun yang diriset — kemungkinan masih berupa kerangka kebijakan, belum operasional (lihat bagian 6).

### 1.1 Taksonomi jenis bencana resmi (13 jenis, 3 klasifikasi, kode 3-digit)

Sumber: *Juklak Standar Data Kejadian dan Dampak Bencana* (turunan Peraturan BNPB No. 1/2023). Ini **taksonomi yang sudah dibakukan secara nasional** — menjawab langsung pertanyaan desain terbuka di 02 bagian 4 poin 3 ("taksonomi jenis & tingkat keparahan bencana: pakai yang sudah ada atau buat baru").

| Klasifikasi | Kode | Jenis bencana | Nama kejadian (sub-jenis) |
|---|---|---|---|
| Bencana alam | 101 | Banjir | Banjir rob, banjir bandang, banjir & tanah longsor, banjir drainase/selokan, banjir waduk, banjir genangan, tanggul jebol |
| Bencana alam | 102 | Tanah longsor | Longsor, gerakan tanah |
| Bencana alam | 103 | Gelombang pasang & abrasi | Gelombang pasang, abrasi pantai |
| Bencana alam | 104 | Cuaca ekstrem | Puting beliung, angin kencang, angin topan, hujan es, siklon tropis, suhu udara ekstrem |
| Bencana alam | 105 | Kekeringan | Kekeringan meteorologis, hidrologis, pertanian |
| Bencana alam | 106 | Kebakaran hutan & lahan | Kebakaran hutan, lahan, lahan gambut |
| Bencana alam | 107 | Gempabumi | Gempa tektonik, vulkanik, gempabumi runtuhan |
| Bencana alam | 108 | Tsunami | Seismogenik, nonseismik, lokal, regional, jarak jauh, meteorologi, mikrotsunami |
| Bencana alam | 109 | Erupsi gunung api | Awan panas guguran, awan panas, banjir lahar, hujan abu vulkanik, gas vulkanik beracun |
| Bencana nonalam | 201 | Epidemi & wabah penyakit | Wabah penyakit, epidemi |
| Bencana nonalam | 202 | Kebakaran gedung & permukiman | — |
| Bencana nonalam | 203 | Gagal teknologi | Kegagalan industri, kecelakaan industri |
| Bencana sosial | 301 | Konflik sosial | Konflik sosial, teror, kerusuhan sosial |

**Rekomendasi**: skema "Laporan Bencana" OpenSID→OpenKab memakai **kode 3 digit ini langsung** sebagai `jenis_bencana_kode` (bukan membuat enum sendiri), dengan subset yang relevan untuk desa — realistisnya 101, 102, 103, 104, 105, 106, 107 (hidrometeorologi + gempa, sesuai [00-statistik-bencana-dan-urgensi.md](00-statistik-bencana-dan-urgensi.md) yang menunjukkan >99% kejadian adalah hidrometeorologi). Kode 108/109 (tsunami/gunung api) relevan hanya untuk desa pesisir/sekitar gunung api tertentu; 201–301 (nonalam/sosial) kemungkinan di luar skop fitur ini untuk v1.

### 1.2 Kode Identitas Bencana (KIB) — 16 digit

Format: `[2 digit kode provinsi][2 digit kode kabupaten/kota][3 digit kode jenis bencana][8 digit tanggal YYYYMMDD][1 digit index]`

Aturan tambahan:
- Jika satu kejadian berdampak di >1 kabupaten/kota, kode wilayah mengikuti **lokasi episentrum** (atau wilayah terdampak terdekat, jika episentrum di laut).
- Jika satu kejadian melibatkan >1 jenis bencana, ditentukan **satu jenis kejadian utama**.
- Satu kejadian pada hari sama namun jam berbeda, di wilayah berbeda dalam **satu kabupaten/kota yang sama**, dihitung sebagai satu kejadian (dibedakan lewat digit index).
- Penentuan kode wilayah untuk kasus ambigu (episentrum di laut, dll.) dilakukan oleh **Pusat Data, Informasi, dan Komunikasi Kebencanaan (Pusdatinkom BNPB)** melalui verifikasi — bukan oleh BPBD daerah sendiri.

**Implikasi desain**: KIB baru bisa di-assign setelah kejadian **dikonfirmasi sebagai "kejadian bencana" resmi** (lihat ambang batas di 1.3), dan idealnya di-generate/divalidasi di level yang punya visibilitas lintas-kabupaten (BPBD atau BNPB), bukan otomatis oleh OpenSID di level desa. Laporan desa yang belum lolos ambang batas realistisnya **belum punya KIB** — ini jadi salah satu pembeda status lifecycle (lihat bagian 5).

### 1.3 Ambang batas kejadian bencana — kapan laporan jadi "kejadian" resmi

Sebuah peristiwa dihitung sebagai "kejadian bencana" (layak dicatat secara resmi/masuk DIBI) jika penyebabnya salah satu dari 13 jenis di atas **dan** memenuhi *minimal satu* dari kriteria berikut:

1. ≥1 orang meninggal dunia;
2. ≥50 orang terkena dampak/luka/mengungsi;
3. ≥5 unit rumah dan/atau bangunan fasilitas publik rusak;
4. ≥1 hektar lahan terdampak;
5. ada permintaan Pemerintah Daerah untuk bantuan nasional; atau
6. ada penetapan status keadaan darurat bencana.

**Ini jawaban konkret untuk pertanyaan terbuka #3 di 02 bagian 4** (taksonomi tingkat keparahan) — bukan skala keparahan subjektif (ringan/sedang/berat), melainkan **ambang batas biner** (ya/tidak sebuah peristiwa "dihitung"). Implikasinya untuk desain lifecycle: laporan dari desa yang **tidak** memenuhi ambang batas ini tetap sah dan berguna secara operasional (mis. butuh bantuan logistik lokal), tapi secara administratif **bukan** "kejadian bencana" yang akan mendapat KIB atau masuk rekap DIBI. Perlu keputusan desain: apakah OpenKab menampilkan keduanya (dengan flag `memenuhi_ambang_batas: true/false`), atau hanya mem-forward yang memenuhi ambang batas ke BPBD.

### 1.4 Peran Produsen Data vs Walidata — pusat dan daerah

| Peran | Pusat | Daerah |
|---|---|---|
| **Produsen Data** (menghasilkan data sesuai tugas/kewenangan) | Unit kerja di lingkungan BNPB | **BPBD provinsi/kabupaten/kota** |
| **Walidata** (mengumpulkan, memeriksa, mengelola, menyebarluaskan data dari Produsen Data) | **Pusdatinkom BNPB** | Walidata Bencana daerah (diatur per ketentuan satu-data-daerah masing-masing) |

Tugas Produsen Data (Pasal 10 Peraturan BNPB No. 1/2023) yang relevan untuk integrasi teknis:
- Melaksanakan pengumpulan, pengolahan, analisis, penyajian, dan **penyimpanan** data.
- Melaksanakan standar interoperabilitas data & memakai Kode Referensi/Data Induk yang sudah ditetapkan (bukan membuat kode sendiri).
- **Menyampaikan data kepada Walidata** sesuai Standar Data dan Metadata yang berlaku.

**Implikasi desain**: dalam arsitektur OpenSID→OpenKab, **BPBD kabupaten/kota adalah Produsen Data daerah** — bukan OpenKab atau Pemda secara umum. Ini menegaskan kembali rekomendasi di 02 bagian 4 poin 4 (hak akses write sebaiknya terikat ke peran/jabatan BPBD, bukan OPD lain), sekaligus memberi jalur formal: *jika* ke depan OpenKab ingin benar-benar menyalurkan data ke DIBI (bukan hanya baca read-only lewat CKAN seperti saat ini — lihat 02 bagian 6), jalurnya adalah **BPBD selaku Produsen Data mengirim ke Walidata (Pusdatinkom BNPB)**, mengikuti Forum Satu Data Bencana (rapat koordinasi 2×/tahun, Pasal 12) — bukan proses submission otomatis API, setidaknya sejauh yang ditemukan dalam regulasi ini.

### 1.5 Tata kerja & kadens pelaporan DIBI (Perka BNPB No. 7/2012)

Sumber lebih tua yang mendasari aplikasi DIBI — tidak ditemukan tanda dicabut, dan melengkapi kerangka Satu Data Bencana 2023 dengan detail **alur kerja berjenjang** dan **granularitas wilayah per tingkat** yang tidak ada di sumber lain.

**Alur pelaporan berjenjang** (BAB III):
1. **Pusdalops PB / Posko Tanggap Darurat** → membuat laporan harian kejadian bencana (data dinamis).
2. **Sekretariat BPBD kabupaten/kota** → mengumpulkan laporan harian, mencatat data kejadian sesuai format standar, verifikasi dengan OPD terkait, melapor ke BPBD provinsi **per triwulan**.
3. **Sekretariat BPBD provinsi** → verifikasi bersama kabupaten/kota + OPD provinsi, melapor ke Pusat Data Informasi dan Humas BNPB **per semester**.
4. **Pusat Data Informasi dan Humas BNPB** → verifikasi akhir dengan provinsi dan kementerian/lembaga terkait.

**Granularitas wilayah per tingkat DIBI** (BAB V.B) — detail penting yang tidak ditemukan di sumber lain:
- DIBI nasional: detail sampai level **kabupaten/kota**.
- DIBI provinsi: detail sampai level **kecamatan**.
- DIBI kabupaten/kota: detail sampai level **desa/kelurahan**.

**Implikasi desain**: ini mengonfirmasi bahwa granularitas desa memang levelnya DIBI kabupaten/kota — sejalan dengan rencana OpenKab menyimpan Laporan Bencana sampai level desa. Alur berjenjang (harian → triwulan → semester) memberi kadens konkret untuk kapan laporan perlu "dibekukan" jadi data statis sebelum diteruskan ke provinsi. Admin DIBI berjenjang (BAB V.F) juga berwenang **menghapus/mengubah** data yang tidak valid di tingkat atasnya (provinsi mengoreksi data kab/kota; nasional mengoreksi data provinsi) — pola otorisasi berjenjang yang relevan untuk desain permission OpenKab (siapa yang bisa mengoreksi laporan yang sudah diteruskan).

### 1.6 Data dinamis vs statis — kadens pelaporan

- **Data dinamis**: data kejadian yang masih berubah sesuai perkembangan selama tanggap darurat. **Disampaikan minimal 1× sehari**, atau sesuai kesepakatan Pos Komando Penanganan Darurat Bencana.
- **Data statis**: data yang sudah tidak berubah (final), disampaikan ke Walidata **sesuai periode yang ditentukan** (bulanan/triwulan/semester/tahunan) — ini proses verifikasi oleh BPBD provinsi/kabupaten/kota berkoordinasi dengan OPD terkait.

**Implikasi desain**: field laporan bencana OpenKab butuh pembeda `is_final`/`status_verifikasi` yang selaras — laporan yang masih berjalan (dinamis) bisa diperbarui berkali-kali dengan jejak riwayat (bukan overwrite), baru "dibekukan" jadi data statis setelah proses verifikasi selesai.

---

## 2. Formulir/instrumen resmi per tahap (field-level)

Bagian ini merangkum isi formulir resmi yang ditemukan — field-level, bukan ringkasan tujuan — untuk tiap tahap siklus bencana di atas.

### 2.1 Pra-bencana — Formulir Profil Daerah (Form PD, Perka BNPB No. 8/2011)

Formulir ini **lebih tua** dari kerangka Satu Data Bencana 2023 dan belum menggunakan istilah "ancaman/kerentanan/kapasitas/keterpaparan" — tapi isinya tumpang tindih signifikan dengan kategori "Data prabencana" yang baru. Field yang dicakup:

- **Geografis**: letak (lintang/bujur, tinggi dpl), luas wilayah, batas wilayah, geologi, klimatologi, geomorfologi, topografi, fisiografi, stratigrafi, kondisi tanah, hidrologi.
- **Tata guna lahan**: uraian, luas (ha), proporsi (%).
- **Gunung api**: nama, tipe, nama/jumlah kawah, lokasi (LS/BT), tinggi dpl, jarak ke kab/kota terdekat, status aktif/nonaktif, sejarah letusan.
- **DAS (Daerah Aliran Sungai)**: nama sungai, hulu, muara, daerah aliran (kecamatan), karakteristik/kondisi.
- **Danau**: nama, lokasi, luas, kondisi lingkungan.
- **Jalan**: ruas, status (nasional/provinsi/kab), panjang, lebar, permukaan, kondisi.
- **Jembatan**: nama, status, panjang/lebar, konstruksi, kondisi, koordinat.
- **Cakupan air bersih**: PAM, PMA, PAH, sumur gali, sumur pompa tangan — per kecamatan.
- **Irigasi**: jenis, panjang saluran, jumlah bendungan/pintu air.
- **Listrik**: sumber energi, daya tersambung (kva) per kecamatan.
- **Telekomunikasi**: jumlah sambungan telepon, jumlah tower per kecamatan.
- **Demografi**: jumlah penduduk per kelompok usia (0–4 s.d. >24 tahun) × jenis kelamin, per kecamatan.
- **Sarana pendidikan**: jumlah bangunan TK/SLB/SD-MI/SMP-MTs/SMA-SMK-MA/PT per kecamatan.
- **Bandar udara & pelabuhan**: kelas, panjang landasan/dermaga, sarana-prasarana.
- **Sarana kesehatan**: RS, Puskesmas, Pustu (SDM, sarana, prasarana, logistik, peralatan).
- **Sarana peribadatan**: jumlah masjid/gereja/pura/wihara/lainnya per kecamatan.
- **Ketersediaan sumber daya**: logistik (pangan/sandang/logistik lain/paket kematian — dengan daftar item sangat rinci, mis. per jenis bahan pangan), peralatan, SDM (relawan, nakes, TNI/Polri, SAR, desa siaga).

**Relevansi untuk OpenSID→OpenKab**: field ini **bukan** data yang diisi saat kejadian — ini data latar yang idealnya sudah tersedia *sebelum* bencana terjadi, dan bisa dipakai OpenKab sebagai konteks (mis. menampilkan "desa X: akses jalan Y dalam kondisi rusak ringan sebelum bencana" di samping laporan kejadian). Mengisi form ini secara penuh untuk tiap desa adalah pekerjaan besar tersendiri, di luar skop MVP; kemungkinan hanya subset kecil (demografi dasar, fasilitas kesehatan/pendidikan/peribadatan) yang relevan untuk ditarik dari data OpenSID yang sudah ada (data desa dasar sudah ada di OpenSID untuk keperluan lain).

### 2.2 Tanggap darurat — Formulir Data Kejadian dan Dampak Bencana (standar terbaru)

Ini formulir **paling relevan** untuk fitur Laporan Bencana — field persis yang dipakai BPBD sebagai Produsen Data saat ini (per Juklak turunan Satu Data Bencana 2023), terdiri dari 8 kelompok field:

**1) Data kejadian bencana**
`jenis_bencana` · `nama_kejadian` · `tanggal_kejadian` (tgl/bln/thn) · `waktu_kejadian` · `lokasi` (provinsi, kabupaten/kota, kecamatan, kelurahan/desa) · `koordinat` (longitude, latitude) · `penyebab_bencana` · `kronologis` · `deskripsi` · `sumber` (informan) · `kondisi_mutakhir` · `status_keadaan_darurat` · `upaya_penanganan` · `dokumentasi` (foto/video) · `sebaran_dampak` · `kode_identitas_bencana` (KIB, diisi setelah lolos ambang batas).

**2) Data kebutuhan**
`dana` · `sumber_daya_manusia` · `sarana_prasarana` · `logistik` · `peralatan` — masing-masing deskriptif (jenis + jumlah), bukan angka tunggal.

**3) Data akibat terhadap manusia** (tabel bersilang: kategori korban × kelompok usia × jenis kelamin)
Kategori korban: **meninggal, hilang, luka/sakit, terdampak, mengungsi**. Kelompok usia: anak-anak (0–17 th), dewasa (18–59 th), lansia (≥60 th) — masing-masing dipecah L/P, plus total. *(Catatan: kerangka kaji cepat 2022 — lihat 2.2b di bawah — memecah lebih detail lagi sampai ke bayi/balita/ibu hamil/disabilitas, jadi field ini sebaiknya mendukung breakdown granular opsional.)*

**4) Data kerusakan & kerugian sosial-ekonomi**
Per kategori — **sawah, lahan, kebun, hutan, kolam** (luas dalam ha + taksiran kerugian Rp), **kios/toko, pabrik** (jumlah unit rusak berat/sedang/ringan/terendam + taksiran kerugian).

**5) Data kerusakan & kerugian prasarana/sarana vital**
Jaringan air bersih/minum, jaringan listrik, jaringan telekomunikasi, jaringan irigasi, jaringan jalan (km) & jembatan (unit RB/RS/RR), jaringan transportasi (pelabuhan/bandara/terminal/stasiun), sarana pengisian bahan bakar umum — masing-masing + taksiran kerugian Rp.

**6) Data kerusakan & kerugian rumah**
`rumah_rusak_berat` / `rusak_sedang` / `rusak_ringan` / `terendam` (unit) + taksiran kerugian.

**7) Data kerusakan & kerugian pelayanan dasar**
Rumah ibadat, fasilitas kesehatan, satuan pendidikan, kantor, pasar — masing-masing unit RB/RS/RR/terendam + taksiran kerugian.

**8) Data aset & layanan penanganan kedaruratan**
Uraian barang yang dipakai untuk melayani penanganan darurat (bebas teks).

### 2.2b Instrumen Kaji Cepat (Format-1/2, Perka BNPB No. 3/2022)

Dipakai **TRC PB kabupaten/kota** (bukan desa) sebagai bagian verifikasi lapangan BPBD, dengan dua varian: **Format-1 (siaga darurat)** untuk bencana *slow-onset* (bisa diamati perkembangannya), dan **Format-2 (tanggap darurat)** untuk kejadian yang sudah terjadi. Field tambahan yang **tidak** ada di formulir standar 2.2 di atas, tapi relevan untuk desain field verifikasi BPBD:

- **Kelompok rentan** dipecah jauh lebih granular: bayi (0–11 bulan), balita (12–59 bulan), anak-anak (5–17 th), lansia (≥60 th), ibu hamil, ibu menyusui, disabilitas, orang sakit — ditambah "kelompok khusus": ODGJ, wanita usia subur (WUS).
- **Jumlah KK** (bukan hanya jumlah jiwa) terancam/terdampak/mengungsi.
- **Informasi kesehatan wilayah**: cakupan imunisasi bayi, data endemisitas penyakit menular, fasilitas kesehatan yang masih berfungsi (dengan kapasitas tempat tidur & BOR/*bed occupation rate*), kebutuhan pos kesehatan & tenaga kesehatan.
- **Kebutuhan logistik granular per kategori**: air bersih (liter, standar 15 liter/orang/hari), jamban (standar 1:20 orang), pangan (standar 2.100 kkal + 50gr protein/orang/hari), nonpangan (selimut, alas tidur, pakaian dewasa/anak, paket bayi), shelter (gedung/tenda).
- **Ketersediaan peta jalur evakuasi** & **akses menuju lokasi** (hambatan, alternatif jalan, estimasi waktu tempuh).
- **Potensi bencana ikutan/susulan**.
- **Status siaga/tanggap darurat**: rekomendasi eksplisit ya/tidak + perkiraan lama waktu status berlaku — field ini yang jadi dasar keputusan Bupati menetapkan status darurat (lihat 02 bagian 4 poin 1 & bagian 3.7 di bawah).

**Timeline wajib** (relevan untuk SLA notifikasi OpenKab):
- Kaji cepat: **≤1×24 jam** sejak info diterima dari masyarakat/relawan/petugas lokal.
- Laporan awal hasil kaji cepat: **≤1×24 jam** sejak tim tiba di lokasi.
- Laporan lanjutan: **≤3×24 jam** sejak tim tiba di lokasi.

**Susunan TRC minimal**: ketua tim + anggota kompeten bidang kesehatan, sosial, infrastruktur, pengelolaan data-informasi, logistik-peralatan, dan tenaga pendukung.

### 2.3 Pasca-bencana — Jitupasna/PDNA (Perka BNPB No. 15/2011)

Fase rehabilitasi-rekonstruksi, 12 formulir (F01–F12), jauh lebih granular dan **per sektor**: perumahan, pendidikan, kesehatan, perlindungan sosial, ekonomi produktif, infrastruktur, lintas sektor. Tiap sektor formulirnya berisi: jumlah unit rusak (berat/sedang/ringan) × kepemilikan (negeri/swasta), harga satuan kerusakan, biaya pembersihan puing, estimasi kebutuhan pemulihan sementara (mis. untuk pendidikan: jumlah sekolah darurat yang dibutuhkan; untuk kesehatan: jumlah tenaga kesehatan bantuan, biaya pemulasaraan jenazah). Formulir 06 bahkan turun ke **level rumah tangga** (survei livelihood pasca-bencana: sumber nafkah sebelum/sesudah, kebutuhan pemulihan ekonomi, perlindungan perempuan & anak).

**Relevansi untuk OpenSID→OpenKab**: fase ini terjadi **minggu/bulan setelah** kejadian, dijalankan tim gabungan lintas-OPD (bukan BPBD sendirian), dan granularitasnya jauh melebihi kebutuhan pelaporan real-time desa→BPBD. **Di luar skop MVP** — dicatat di sini untuk kelengkapan peta kebutuhan data, dan sebagai potensi fase lanjutan (mis. jika OpenKab suatu saat ingin menyediakan data awal untuk proses Jitupasna, field kerusakan rumah/fasilitas dari Laporan Bencana tanggap-darurat bisa jadi input awal sebelum verifikasi detail per sektor).

### 2.4 Pelaporan Desa ke Kabupaten — Dana Desa Tanggap Darurat (Kepmen Desa PDTT No. 71/2021)

Temuan penting: Kepmen Desa PDTT No. 71/2021 mendefinisikan siklus penanganan bencana di desa sendiri (pencegahan & mitigasi → kesiapsiagaan → tanggap darurat → rehabilitasi & rekonstruksi — selaras dengan kerangka Satu Data Bencana di bagian 1), dan — yang paling relevan untuk desain Laporan Bencana — **mewajibkan desa membuat laporan tersendiri ke Bupati/Wali Kota setiap kali Dana Desa dipakai untuk tanggap darurat**. Ini adalah **jalur pelaporan desa→kabupaten kedua yang berdiri sendiri**, terpisah dari jalur operasional desa→BPBD/Pusdalops di bagian 2.2 — lihat catatan rekonsiliasi di bagian 6.

**Proses pengambilan keputusan tanggap darurat di desa**:
1. Kepala Desa mengaktifkan **Rencana Kontinjensi** (disusun saat kesiapsiagaan) → menjadi **Rencana Operasi Tanggap Darurat**.
2. **Musyawarah Desa Khusus** digelar, minimal dihadiri: Kepala Desa, Perangkat Desa, BPD, tokoh masyarakat/perwakilan warga.
3. Proses & hasil musyawarah didokumentasikan dan ditandatangani seluruh peserta.
4. Jika Dana Desa tidak cukup/tidak bisa diakses segera, Musyawarah Desa Khusus menetapkan sumber dana talangan.
5. Kode rekening: bidang **[5] Penanggulangan Bencana, Keadaan Darurat, dan Mendesak** di APB Desa Perubahan.

**Field wajib laporan penggunaan Dana Desa tanggap darurat** (disampaikan ke Bupati/Wali Kota **dan** Kementerian Desa PDTT, serta diinformasikan ke masyarakat):
1. Kejadian bencana, jumlah korban, dan kerugian.
2. Keputusan tanggap darurat hasil Musyawarah Desa Khusus.
3. Langkah-langkah tanggap darurat yang dilakukan.
4. Rincian penggunaan anggaran.
5. Dokumen Musyawarah Desa Khusus (keputusan + tanda tangan peserta).
6. Dokumentasi penggunaan Dana Desa.

**Kelompok rentan menurut Kepmen Desa 71/2021** (Tabel 1) — melengkapi daftar di 2.2b dengan kategori **sosial-ekonomi** yang tidak muncul di formulir BNPB manapun: perempuan kepala keluarga, warga miskin ekstrem (2 kategori), warga berpenyakit kronis/menahun, warga tanpa jaring pengaman sosial — selain kelompok fisik standar (bayi/balita/anak, ibu hamil/menyusui, lansia/disabilitas). Relevan untuk Dinas Sosial (3.6) dalam menentukan prioritas bantuan.

**Sumber data pendukung**: panduan ini menyebut **Data Desa Berbasis SDGs Desa** (satu-nama-satu-alamat, level RT, diolah lewat Sistem Informasi Desa/SID) sebagai basis data kerawanan & kelompok rentan desa — konkretnya ini data yang **sudah ada di OpenSID** untuk keperluan lain, dan bisa langsung dipakai mengisi sebagian Form PD (2.1) tanpa pendataan baru.

**Implikasi desain**: fitur Laporan Bencana OpenSID→OpenKab sebaiknya mengakomodasi **dua keluaran dari satu kejadian** — (a) laporan operasional/faktual ke BPBD (format 2.2, memicu kaji cepat), dan (b) jika desa memakai Dana Desa, laporan pertanggungjawaban keuangan terpisah ke Bupati/Wali Kota + Kemendesa PDTT (field di atas). Field #1–3 di laporan keuangan ini tumpang-tindih dengan laporan ke BPBD — satu input desa, dua tujuan pelaporan — sehingga skema "Laporan Bencana" sebaiknya menyimpan field inti sekali dan menandai status "sudah dilaporkan ke Bupati/Kemendesa" terpisah dari status "diteruskan ke BPBD", bukan membuat formulir kedua dari nol.

---

## 3. Kebutuhan data per pemangku kepentingan

Melanjutkan pemetaan pemangku kepentingan di [01](01-riset-sistem-dan-pemangku-kepentingan.md) bagian 2–5, berikut kebutuhan data konkret tiap pihak — field apa yang mereka **isi** (↑) dan field apa yang mereka **butuh baca** (↓). Setiap subbagian diberi label **tahap siklus bencana** (1.0) tempat pihak tersebut aktif — hampir semuanya tahap **(b) saat tanggap darurat**, konsisten dengan skop utama fitur ini (lihat Ringkasan Eksekutif); yang menyimpang dari itu ditandai eksplisit.

### 3.1 Warga (pelapor awal, informal) — alur pelaporan langsung warga

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — sub-kegiatan pengkajian cepat tahap awal (laporan pertama, sebelum verifikasi).*

Ini **flow kunci** fitur ini (laporan pertama yang memicu seluruh lifecycle), jadi diriset lebih dalam: dasar hukumnya, dan lima preseden nyata pelaporan warga langsung (bukan asumsi desain semata).

**Dasar hukum — pelaporan warga bersifat informal, bukan kewajiban formal.** UU Nomor 24 Tahun 2007 tentang Penanggulangan Bencana, **Pasal 26–27** (Bab V, Hak dan Kewajiban Masyarakat), dibaca langsung: warga punya **hak** atas informasi kebencanaan (Pasal 26), dan **kewajiban** yang relevan hanya "memberikan informasi yang benar kepada publik tentang penanggulangan bencana" (Pasal 27 huruf c) — kewajiban memberi info yang *benar*, bukan kewajiban mengisi laporan terstruktur apa pun. **Tidak ada pasal yang mewajibkan format/field pelaporan warga.** Ini mengonfirmasi arah desain yang sudah diasumsikan: form warga harus serendah mungkin friksinya, bukan form kepatuhan.

**Lima preseden nyata pelaporan warga langsung** (semua sistem yang benar-benar dipakai publik, bukan rancangan di atas kertas):

| Sistem | Field yang diminta dari warga | Sumber |
|---|---|---|
| **PetaBencana.id** (lihat skema lengkap di 4.5) | `disaster_type` (pilihan pendek: flood/earthquake/extreme wind/forest fire/haze/volcano) · `location` · `created_at` · teks bebas · foto opsional | Dokumentasi API resmi — preseden paling dekat dengan yang dibutuhkan OpenSID. |
| **Layanan 112** (Permenkominfo No. 10/2016) | Operator panggilan **hanya diwajibkan** mencatat: nomor telepon, lokasi, dan waktu penerimaan (Pasal 15 ayat 2 huruf d) — tidak ada field insiden terstruktur lain yang diwajibkan secara nasional. Kategori kejadian dibatasi 7 jenis besar: kebakaran, kerusuhan, kecelakaan, **bencana alam**, masalah kesehatan, gangguan kamtibmas, keadaan darurat lainnya (Pasal 4 ayat 2) — jauh lebih sederhana dari taksonomi 13-jenis BNPB (1.1). Detail isian per insiden diserahkan ke SOP masing-masing pemda (Pasal 18), tidak distandarkan nasional. | Dibaca langsung dari teks regulasi. |
| **JAKI "JakLapor"** (Pemprov DKI Jakarta) | Alur: foto dulu → pilih kategori laporan → isi deskripsi + penanda lokasi → atur visibilitas (tersembunyi/tampil) → konfirmasi laporan akurat. Pola **"foto dulu, form kemudian"**, bukan form-first. | Pusat bantuan JAKI (halaman daftar kategori spesifik tidak berhasil diakses — host tidak merespons). |
| **MAGMA Indonesia "Lapor Bencana"** (Badan Geologi, disebut juga *Society/Community Reporting System*) | Disebutkan sebagai "media pelaporan kejadian bencana geologi bagi masyarakat... di sekitar wilayah bencana" — preseden resmi pemerintah untuk pelaporan warga khusus bencana geologi (gempa/gunung api/gerakan tanah). **Field persisnya tidak berhasil diverifikasi** dari sumber mana pun yang diriset (artikel sekunder hanya menjelaskan tujuan fitur, bukan daftar isian). | Situs resmi ESDM/Badan Geologi — perlu cek langsung ke aplikasi/`magma.esdm.go.id` untuk field pasti. |
| **Ushahidi** (platform crowdsourcing krisis generik, dipakai luas secara internasional) | **Sengaja tidak punya skema baku** — versi platform saat ini dirancang sebagai *survey builder* yang bisa dikonfigurasi bebas per kebutuhan, bukan form tetap dengan field title/description/category/location bawaan. | Dokumentasi resmi Ushahidi Platform v3. |

**Konvergensi dari seluruh preseden** (bukan satu pun yang membutuhkan field berat dari warga): jenis kejadian (pilihan pendek, bukan taksonomi lengkap) + lokasi + waktu + media (foto/video, didorong tapi opsional) + deskripsi bebas. **Tidak ada preseden yang meminta warga mengisi**: kode jenis bencana resmi, data korban terstruktur, taksiran kerugian, atau identitas kejadian resmi (KIB) — semua itu konsisten ditempatkan sebagai pekerjaan verifikasi oleh aparat/operator (lihat 3.3 dan 3.5), bukan oleh pelapor awal.

| Arah | Data |
|---|---|
| ↑ Isi (minimal, informal) | Jenis kejadian (pilihan pendek yang mudah dikenali awam — mis. banjir/longsor/angin kencang/gempa/kebakaran/lainnya — bukan 13 kode BNPB penuh) · lokasi (titik GPS otomatis + opsi koreksi manual/alamat/RT-RW) · waktu (default waktu submit, bisa dikoreksi) · foto/video (opsional, didorong — pola "foto dulu" dari JAKI) · deskripsi singkat bebas teks · kontak pelapor (untuk follow-up internal, bukan untuk publik) |
| ↓ Baca | Status laporan sendiri (diterima/diverifikasi/ditindaklanjuti) — ini keluhan transparansi yang eksplisit disebut di riset 01 bagian 1 |

Warga **tidak** mengisi field teknis (KIB, kode jenis bencana resmi 13-jenis, taksiran kerugian Rp, data korban terstruktur) — itu pekerjaan verifikasi aparat desa/BPBD. Field warga murni deskriptif dan singkat, konsisten dengan seluruh lima preseden di atas.

### 3.2 RT/RW/Satlinmas/Satgas Destana (konsolidasi tingkat dusun)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — konsolidasi lapangan tingkat dusun, sebelum masuk ke verifikasi resmi desa.*

| Arah | Data |
|---|---|
| ↑ Isi | Rekap jumlah laporan warga per RT/RW · estimasi awal KK/jiwa terdampak · kondisi akses jalan lokal · kebutuhan mendesak yang teramati langsung (evakuasi, logistik darurat) |
| ↓ Baca | Instruksi/arahan dari Kepala Desa atau Pusdalops jika ada |

Gap riset (dicatat di 01 bagian 3): belum ada sumber yang menegaskan apakah Satlinmas/Satgas Destana mengisi form terstruktur apa pun saat ini, atau sekadar melapor lisan ke Kepala Desa. Untuk v1, kemungkinan pihak ini **tidak** jadi pengguna langsung OpenSID/LayananDesa/KelolaDesa — datanya masuk lewat Kepala Desa/operator sebagai perantara.

### 3.3 Kepala Desa/Sekdes/operator OpenSID (verifikasi & pelaporan resmi desa)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** (verifikasi & pelaporan resmi — peran utama) — ditambah jalur paralel yang menyentuh akuntabilitas pascabencana-adjacent jika Dana Desa dipakai (lihat paragraf Dana Desa di bawah).*

Ini **pengguna utama** sisi desa — field yang perlu diisi mendekati penuh **Formulir Data Kejadian dan Dampak Bencana** (2.2), minus bagian yang jelas-jelas domain BPBD (taksiran kerugian Rp per sektor, KIB):

| Arah | Data |
|---|---|
| ↑ Isi | Jenis bencana (dari 13 kode BNPB) · tanggal/waktu kejadian · lokasi (otomatis: desa ybs, + dusun/RT-RW jika relevan) · koordinat · kronologis & deskripsi · kondisi cuaca saat pelaporan · **data korban per kategori** (meninggal/hilang/luka berat/luka ringan/mengungsi/terdampak) dipecah usia & jenis kelamin, idealnya termasuk kelompok rentan (bayi/balita/lansia/ibu hamil/disabilitas) sesuai kerangka kaji cepat · **kerusakan rumah** (RB/RS/RR/terendam, jumlah unit) · **kerusakan fasilitas desa** (kantor desa, sekolah, tempat ibadah, faskes tingkat desa) · **kondisi akses** (jalan/jembatan desa, masih bisa dilalui atau tidak) · **jumlah pengungsi** & lokasi pengungsian (jika ada) · **kebutuhan mendesak** (logistik, air bersih, tenaga, evakuasi) · **upaya yang sudah dilakukan** di tingkat desa · dokumentasi foto/video |
| ↓ Baca | Status tindak lanjut dari BPBD/Pusdalops · instruksi/rekomendasi dari BPBD jika ada |

Ini juga titik tempat **status lifecycle berubah** dari "baru" (dari warga) menjadi "diverifikasi" (02 bagian 4 poin 1) — operator OpenSID yang menegaskan laporan warga sudah dicek dan menambahkan detail resmi.

Jika desa memakai **Dana Desa** untuk tanggap darurat, Kepala Desa/operator juga perlu menyiapkan **laporan pertanggungjawaban keuangan terpisah** ke Bupati/Wali Kota dan Kementerian Desa PDTT (field lengkap di 2.4) — hasil Musyawarah Desa Khusus, rincian anggaran bidang [5], dan dokumentasinya. Ini alur administratif tambahan yang berjalan paralel dengan status lifecycle BPBD, bukan bagian darinya.

### 3.4 Camat/Kasi Trantib (kecamatan — notifikasi paralel, SPM, program Kencana)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — peran read/notifikasi paralel, bukan verifikasi tambahan.*

| Arah | Data |
|---|---|
| ↑ Isi | Ringkasan kondisi lintas-desa di kecamatan tersebut (agregasi, bukan input baru) · catatan koordinasi lintas-desa jika ada |
| ↓ Baca | Semua laporan dari desa-desa di kecamatannya (visibilitas read, untuk SPM sub-urusan Bencana & kesadaran situasi — lihat 01 bagian 5) · agregasi jumlah korban/kerusakan per kecamatan |

Sesuai rekomendasi 01 bagian 5, kecamatan **diberi tahu paralel**, bukan jadi gerbang wajib — jadi field kecamatan di sini bersifat *read + ringkasan*, bukan proses approval/verifikasi tambahan.

### 3.5 Pusdalops-PB / BPBD Kabupaten (Produsen Data, TRC kaji cepat)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — pengkajian cepat, penentuan status keadaan darurat (rekomendasi ke Bupati, Pasal 51 UU 24/2007).*

Pihak dengan kebutuhan data **paling lengkap** — mencakup seluruh 8 kategori Formulir Data Kejadian & Dampak Bencana (2.2) ditambah instrumen kaji cepat granular (2.2b):

| Arah | Data |
|---|---|
| ↑ Isi (hasil verifikasi/kaji cepat TRC, melengkapi laporan desa) | **Taksiran kerugian Rp** per kategori kerusakan (sosek, prasarana vital, rumah, pelayanan dasar) · **KIB** (setelah lolos ambang batas, 1.3) · rekomendasi status siaga/tanggap darurat + perkiraan durasi · kebutuhan sumber daya tervalidasi (dana/SDM/sarana/logistik/peralatan: tersedia vs diperlukan vs kekurangan) · data bantuan masuk (dalam/luar negeri: tanggal, jenis, jumlah, nilai) · data relawan yang dimobilisasi · potensi bencana susulan |
| ↓ Baca | **Semua laporan desa** di kabupaten tersebut (baru & terverifikasi) · agregasi lintas-desa/kecamatan · status tindak lanjut masing-masing laporan |

Ini peran **Produsen Data daerah** secara formal (1.4) — satu-satunya pihak yang berwenang menyampaikan data ke Walidata (Pusdatinkom BNPB)/DIBI secara resmi. Permission `laporan-bencana-write` di OpenKab (02 bagian 2) paling masuk akal dipegang pihak ini.

### 3.6 OPD lintas sektor (Dinsos, Dinkes, Dinas PU, Satpol PP, Dinas Kominfo)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** untuk sebagian besar OPD; Dinas Kesehatan sedikit menyentuh transisi ke **(c) pascabencana** (potensi wabah pascabencana).*

Melanjutkan 01 bagian 4 — kebutuhan data per OPD, dipetakan ke kategori resmi di 2.2:

| OPD | Data yang dibutuhkan (subset dari Laporan Bencana) |
|---|---|
| **Dinas Sosial** | Data korban *by name by address* (meninggal/hilang/mengungsi) untuk penyaluran bantuan · lokasi & kapasitas pengungsian · data kelompok rentan di pengungsian (demografi granular 2.2b) — relevan untuk penentuan jenis bantuan |
| **Dinas Kesehatan** | Data korban luka/sakit · fasilitas kesehatan yang masih berfungsi + kapasitas (BOR) · kebutuhan tenaga kesehatan & obat-obatan · potensi wabah pasca-bencana |
| **Dinas PU/PUPR** | Kerusakan & kerugian prasarana/sarana vital (jalan, jembatan, irigasi, jaringan air/listrik) · status akses wilayah (terisolasi/tidak) — **ini persis titik yang menurut temuan Ombudsman (01 bagian 1) tidak sinkron dengan BPBD**, jadi field ini krusial untuk konsistensi lintas-instansi |
| **Satpol PP** | Status evakuasi & ketertiban umum — data operasional, bukan data korban/kerusakan |
| **Dinas Kominfo** | Ringkasan untuk komunikasi publik (bukan data mentah) — relevan jika dashboard OpenKab juga menyediakan tampilan publik |

Rekomendasi desain (konsisten dengan 02 bagian 4 poin 4): OPD-OPD ini butuh **akses baca** (bukan tulis) ke subset Laporan Bencana yang relevan dengan domainnya — bukan role tulis terpisah, agar data tetap satu sumber kebenaran sesuai rekomendasi "satu data" Ombudsman.

### 3.7 Bupati/Sekda (keputusan status darurat)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — kewenangan penetapan status darurat skala kabupaten/kota (Pasal 51 UU 24/2007).*

| Arah | Data |
|---|---|
| ↑ Isi | Keputusan resmi (SK penetapan status darurat/siaga/transisi pemulihan) — bukan data lapangan, melainkan output keputusan |
| ↓ Baca | **Kesimpulan & rekomendasi** dari laporan kaji cepat TRC (2.2b: rekomendasi status ya/tidak + perkiraan durasi) · ringkasan agregat seluruh kabupaten (bukan detail per-laporan) |

### 3.8 BNPB/Walidata pusat (DIBI, agregasi nasional)

*Tahap siklus bencana (1.0): **semua tahap** — DIBI mengagregasi data prabencana, tanggap darurat, dan pascabencana (bagian 1); untuk skop fitur ini, data yang relevan dikirim/dibaca adalah data final tahap (b).*

| Arah | Data |
|---|---|
| ↑ Terima (dari BPBD selaku Produsen Data daerah) | Data kejadian & dampak bencana versi final/statis, dengan KIB, sesuai Standar Data & Metadata (1.4) |
| ↓ Sebar | Data agregat nasional (DIBI, dipakai untuk analisis tren — lihat [00-statistik-bencana-dan-urgensi.md](00-statistik-bencana-dan-urgensi.md)) |

Sejauh riset 02 bagian 6, jalur ini **masih manual/institusional** (lewat Forum Satu Data Bencana, rapat koordinasi), bukan API submission otomatis — jadi OpenKab saat ini hanya **konsumen** data DIBI (read-only via CKAN), bukan penyumbang data ke DIBI secara teknis.

---

## 4. Kebutuhan data per sistem/aplikasi target

Melanjutkan topologi sistem di [02](02-desain-arsitektur-sistem.md) bagian 1. Sama seperti bagian 3, setiap subbagian diberi label **tahap siklus bencana** (1.0) — semua sistem berikut dirancang untuk tahap **(b) saat tanggap darurat**, karena itulah skop utama fitur ini (lihat Ringkasan Eksekutif); sistem yang juga menyentuh data prabencana/pascabencana (mis. DIBI) ditandai terpisah.

### 4.1 OpenSID / LayananDesa / KelolaDesa (desa)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat**.*

- **LayananDesa** (warga): subset minimal — field 3.1 (jenis, lokasi, waktu, foto, deskripsi, kontak). Form sederhana, mobile-first (sesuai rekomendasi 01 bagian 7: hindari aplikasi baru, pakai yang sudah dipakai warga).
- **OpenSID / KelolaDesa** (perangkat desa): field penuh 3.3 — form verifikasi & pelaporan resmi, idealnya di admin OpenSID yang sudah dipakai Kepala Desa/operator sehari-hari (bukan aplikasi terpisah, konsisten dengan 01 bagian 7).
- Ketiganya baca/tulis ke **database gabungan** yang sama (02 bagian 1) — bukan database terpisah per aplikasi.

### 4.2 Skema "Laporan Bencana" di database gabungan

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** (lihat catatan skop di bagian 5).*

Lihat usulan skema lengkap di bagian 5 — di sini dicatat prinsip desainnya: skema ini **net new** (02 bagian 3), didefinisikan di database gabungan (bukan di OpenKab, konsisten dengan pola arsitektur `*ApiService` yang sudah ada), dan field-nya memetakan ke 2.2 (Formulir Data Kejadian & Dampak Bencana) sebagai baseline + lapisan metadata lifecycle.

### 4.3 OpenDK (kecamatan)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat**.*

Read-only lewat API (02 bagian 1) — field yang relevan terbatas pada 3.4 (ringkasan/agregasi lintas-desa di kecamatan tersebut). Tidak ada kebutuhan tulis khusus untuk OpenDK dalam fitur ini.

### 4.4 OpenKab (kabupaten/BPBD dashboard)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** (utama) — dashboard juga menyajikan ringkasan DIBI lintas-tahap untuk statistik, lihat 4.7.*

Kebutuhan data paling luas — gabungan 3.5 (BPBD/Pusdalops, lewat `LaporanBencanaApiService`) + 3.6 (visibilitas lintas-OPD) + 3.7 (ringkasan untuk Bupati/Sekda). Field tambahan **khusus OpenKab** (bukan dari standar BNPB, murni kebutuhan UX aplikasi):
- Status lifecycle (`baru` → `diverifikasi` → `diteruskan` → `ditindaklanjuti` → `selesai`, 02 bagian 4 poin 1).
- Log riwayat perubahan status (siapa mengubah, kapan) — untuk akuntabilitas, menjawab keluhan Ombudsman soal transparansi (01 bagian 1).
- Flag `memenuhi_ambang_batas` (1.3) untuk membedakan laporan operasional biasa vs kejadian bencana resmi ber-KIB.
- View agregat per desa/kecamatan (dashboard), bukan hanya daftar laporan individual.

### 4.5 PetaBencana.id (forwarding eksternal — field mapping & gap)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** — khusus visibilitas lokasi kejadian real-time, bukan rekap dampak.*

Skema PetaBencana.id (didapat dari dokumentasi resmi) jauh **lebih sempit** dari standar BNPB:

| Field PetaBencana.id | Tipe | Mapping dari Laporan Bencana OpenKab |
|---|---|---|
| `disaster_type` | string, salah satu dari 6 hazard: flood, earthquake, extreme wind, forest fire, haze, volcano | Subset dari 13 kode BNPB — **gap**: tidak ada longsor, kekeringan, tsunami, gagal teknologi, konflik sosial sebagai kategori native di PetaBencana.id |
| `location` | lat/lng (EPSG:4326) | `koordinat` |
| `created_at` | ISO 8601 | `tanggal_kejadian` + `waktu_kejadian` |
| `text` / `title` | string bebas | `deskripsi` / `kronologis` |
| `image_url` / `image_id` | string | `dokumentasi` |
| `card_data.report_type` + atribut spesifik hazard (mis. `flood_depth` dalam cm, dengan band Minor <70 / Moderate 70–150 / Severe >150) | bervariasi per hazard | **Tidak ada padanan langsung** di skema BNPB — field severity PetaBencana.id (flood_depth, structureFailure, accessabilityFailure, dll.) perlu dipetakan manual per jenis bencana jika ingin forward data ke sana |

**Gap penting**: PetaBencana.id **tidak punya field untuk data korban** (meninggal/luka/mengungsi) atau kerusakan rumah/infrastruktur dalam skema laporannya — platform ini dirancang untuk peta sebaran titik kejadian real-time (terutama banjir), bukan rekap dampak. Jika OpenKab meneruskan data ke PetaBencana.id (02 bagian 6.1 Opsi B), yang terkirim realistisnya hanya **lokasi + jenis + deskripsi + foto** — bukan data korban/kerusakan yang jadi nilai tambah utama laporan desa terverifikasi. Ini pertimbangan penting: jalur PetaBencana.id melengkapi *visibilitas lokasi kejadian*, bukan pengganti data lengkap yang tetap perlu tersimpan di database gabungan/OpenKab.

### 4.6 InAWARE (eksternal, black-box)

*Tahap siklus bencana (1.0): **(b) saat tanggap darurat** (asumsi — skema belum dikonfirmasi).*

Tidak ada skema publik yang ditemukan (02 bagian 6.1) — field mapping belum bisa dirancang sampai ada konfirmasi dari BNPB/PDC soal format data yang diterima (jika ada jalur tulis sama sekali).

### 4.7 DIBI (pelaporan ke pusat, potensi masa depan)

*Tahap siklus bencana (1.0): **semua tahap** — DIBI mencakup data prabencana, tanggap darurat, dan pascabencana secara nasional; skema yang relevan untuk fitur ini tetap terbatas pada tahap (b), lihat 3.8.*

Field yang selama ini diakses OpenKab dari DIBI (02 bagian 6, lewat CKAN read-only) sudah sesuai skema agregat per-provinsi (dipakai untuk statistik di [00](00-statistik-bencana-dan-urgensi.md)). Jika ke depan ingin **menyumbang** data (bukan hanya membaca), field yang perlu disiapkan adalah skema penuh 2.2 + KIB — tapi jalurnya institusional (1.4), bukan API submission.

---

## 5. Usulan awal skema field "Laporan Bencana" (sintesis — draft, bukan final)

Berikut draft pengelompokan field, mengikuti 2.2 sebagai baseline standar BNPB, ditambah metadata lifecycle yang genuinely baru untuk OpenKab.

**Catatan penting soal dua "lifecycle" yang berbeda di tabel ini** — mudah tertukar, jadi ditulis eksplisit:
- **"Tahap siklus bencana"** = tahap UU 24/2007 (bagian 1.0): prabencana / **(b) saat tanggap darurat** / pascabencana. Ini menjawab pertanyaan *data ini relevan di fase kebencanaan yang mana*.
- **"Wajib sejak tahap (alur laporan)"** = status workflow verifikasi laporan yang diusulkan di 02 bagian 4 poin 1 (`baru` → `diverifikasi` → `diteruskan` → `ditindaklanjuti`). Ini **bukan** tahap siklus bencana — ini metadata OpenKab sendiri soal *sudah sejauh mana satu laporan diproses*.

Hampir seluruh tabel ini berada di **tahap (b) saat tanggap darurat** secara konsisten — sesuai keputusan skop di Ringkasan Eksekutif — kecuali baris Dana Desa yang eksplisit ditandai sebagai jalur akuntabilitas paralel.

| Kelompok field | Contoh field | Diisi oleh | Tahap siklus bencana (1.0) | Wajib sejak tahap (alur laporan) |
|---|---|---|---|---|
| **Identitas kejadian** | jenis_bencana_kode (13 kode BNPB), tanggal/waktu kejadian, lokasi (desa/kec otomatis dari akun), koordinat, deskripsi, kronologis, penyebab | Warga (dasar) → dilengkapi operator desa | (b) saat tanggap darurat — pengkajian cepat awal | `baru` |
| **Dokumentasi** | foto/video | Warga / operator desa | (b) saat tanggap darurat | `baru` |
| **Data korban** | meninggal/hilang/luka berat/luka ringan/mengungsi/terdampak × usia × jenis kelamin, + kelompok rentan (bayi/balita/lansia/ibu hamil/disabilitas) | Operator desa (verifikasi) | (b) saat tanggap darurat — perlindungan kelompok rentan | `diverifikasi` |
| **Kerusakan tingkat desa** | rumah (RB/RS/RR/terendam), fasilitas desa (kantor desa, sekolah, tempat ibadah, faskes), kondisi akses jalan/jembatan desa | Operator desa (verifikasi) | (b) saat tanggap darurat | `diverifikasi` |
| **Kebutuhan mendesak** | logistik, air bersih, tenaga, evakuasi, shelter (deskriptif) | Operator desa, dilengkapi TRC | (b) saat tanggap darurat — pemenuhan kebutuhan dasar | `diverifikasi` → `diteruskan` |
| **Taksiran kerugian Rp** | per kategori (sosek, prasarana vital, rumah, pelayanan dasar) | BPBD/TRC (kaji cepat) | (b) saat tanggap darurat (taksiran awal) — detail lengkap baru disusun di **(c) pascabencana** lewat Jitupasna (2.3) | `diteruskan` |
| **Status & rekomendasi darurat** | status siaga/tanggap darurat (ya/tidak), perkiraan durasi, KIB (jika lolos ambang batas) | BPBD (kaji cepat) | (b) saat tanggap darurat — penentuan status keadaan darurat | `diteruskan` → `ditindaklanjuti` |
| **Sumber daya & bantuan** | kebutuhan vs tersedia vs kekurangan (dana/SDM/sarana/logistik/peralatan), bantuan masuk (tanggal/jenis/jumlah/nilai), relawan dimobilisasi | BPBD | (b) saat tanggap darurat | `ditindaklanjuti` |
| **Metadata lifecycle (khusus OpenKab, bukan standar BNPB)** | status (baru/diverifikasi/diteruskan/ditindaklanjuti/selesai), is_final (dinamis/statis), memenuhi_ambang_batas, riwayat perubahan status (siapa/kapan), pelapor_id, diverifikasi_oleh, diteruskan_ke | Sistem (otomatis) + aktor terkait | Lintas tahap (metadata proses, bukan data bencana) | Semua tahap |
| **Pertanggungjawaban Dana Desa (jika dipakai, 2.4)** | hasil Musyawarah Desa Khusus (dokumen + tanda tangan peserta), rincian penggunaan anggaran bidang [5], dokumentasi penggunaan dana | Kepala Desa/operator | **Jalur paralel** — terpicu selama (b) saat tanggap darurat, tapi secara substansi akuntabilitas pascabencana-adjacent, bukan bagian dari laporan kejadian (lihat 2.4 dan gap #5) | `diverifikasi` (jalur paralel, lihat 2.4 dan gap #5) |

**Catatan penting**: tabel ini adalah **sintesis awal**, bukan kontrak API final — field detail per kategori (mis. rincian "kerugian sosial-ekonomi" per sawah/kebun/kolam di 2.2) kemungkinan terlalu granular untuk v1 dan perlu diputuskan mana yang benar-benar dibutuhkan MVP vs mana yang bisa menyusul di iterasi berikutnya. Baris untuk data **prabencana** (Form PD, 2.1) dan **pascabencana** (Jitupasna, 2.3) sengaja tidak muncul di tabel sintesis ini — bukan terlupa, tapi karena memang di luar skop MVP (lihat Ringkasan Eksekutif); keduanya tetap didokumentasikan field-level di bagian 2.1/2.3.

---

## 6. Gap dan pertanyaan terbuka

Status per 2026-12-28: riset lanjutan dilakukan untuk keenam gap di bawah. Tiga (1, 4, 5) punya temuan baru yang mempersempit — tapi tidak sepenuhnya menutup — pertanyaannya; dua (2, 3) tetap murni keputusan desain/kebijakan yang tidak bisa dijawab riset lebih lanjut; satu (6) tetap terbuka karena sumber lokal tidak bisa diakses.

1. **Siapa assign KIB?** — *dipersempit.* Membaca ulang teks Juklak sendiri (bagian 1.2) secara lebih cermat: ketentuan verifikasi oleh Pusdatinkom BNPB secara eksplisit **hanya berlaku untuk dua kasus ambigu** — (a) kejadian berdampak di >1 wilayah sehingga kode wilayah perlu ditentukan dari lokasi episentrum, dan (b) episentrum berada di laut. Untuk kasus biasa (satu kabupaten/kota, episentrum di darat), komposisi KIB sepenuhnya deterministik — kode provinsi + kode kabupaten/kota + kode jenis bencana + tanggal + index — sehingga BPBD kabupaten/kota kemungkinan **bisa menyusunnya sendiri** tanpa verifikasi pusat. Yang masih belum pasti: apakah KIB yang disusun sendiri oleh BPBD daerah untuk kasus non-ambigu ini otomatis "resmi," atau tetap perlu disinkronkan/dicatatkan ke Pusdatinkom sebelum final. Perlu konfirmasi langsung ke BNPB/BPBD untuk kepastian penuh.
2. **Flag ambang batas**: apakah OpenKab perlu secara eksplisit menandai laporan yang tidak memenuhi ambang batas (1.3) sebagai kategori terpisah ("laporan operasional" vs "kejadian bencana resmi"), atau cukup satu linimasa dengan field boolean? Tetap murni keputusan UX/produk — tidak ada preseden regulasi yang menjawabnya secara langsung, selain fakta bahwa DIBI sendiri memang tidak mencatat kejadian di bawah ambang batas sebagai "kejadian bencana" sama sekali (bagian 1.5/1.6), yang condong mendukung opsi memisahkan kategori.
3. **Data Pembiayaan Penanggulangan Bencana** (kategori ke-4 di Peraturan BNPB No. 1/2023, bagian 1) — *tetap tidak ditemukan.* Pencarian lanjutan ke arsip BNPB dan peraturan.go.id tetap tidak menemukan juknis/petunjuk teknis turunan untuk kategori ini. Pasal 3 Peraturan BNPB No. 1/2023 menyebut Standar Data mengacu pada ketetapan Pembina Data — kemungkinan aturan turunannya belum diterbitkan atau belum terindeks publik. Tetap di luar skop v1.
4. **Granularitas kelompok rentan** — *bertambah kompleks, bukan makin sederhana.* Ditemukan level **keempat** yang lebih rinci lagi: *Juklak BNPB No. 9 Tahun 2023 tentang Pengelolaan Data dan Informasi Pengungsi Terpilah pada Keadaan Darurat Bencana* memecah kategori rentan standar UU 24/2007 (bayi/balita/anak/ibu hamil-menyusui/disabilitas/lansia) lebih dalam lagi secara operasional — disabilitas dipecah 6 sub-tipe (tuna rungu/netra/wicara, intelektual/mental, ganda), balita/anak ditandai status yatim-piatu/terpisah dari orang tua. Namun cakupan juklak ini **khusus manajemen tempat pengungsian**, bukan pelaporan kejadian/dampak secara umum — jadi ini bukan standar pemersatu, melainkan level tambahan yang relevan hanya jika OpenKab/OpenSID kelak mengelola data pengungsian secara terpisah. Kesimpulan tidak berubah: masih perlu keputusan desain sendiri soal level breakdown yang dipakai di form desa.
5. **Rekonsiliasi dua jalur pelaporan desa** — *ditemukan dasar hukumnya, dan jawabannya mengonfirmasi gap ini nyata, bukan sekadar belum jelas.* **Permendagri Nomor 20 Tahun 2018 tentang Pengelolaan Keuangan Desa, Pasal 23**, berhasil dibaca langsung (lihat Sumber). Ayat (3) menegaskan sub bidang "penanggulangan bencana" dalam Dana Desa memang didefinisikan sebagai "upaya tanggap darurat akibat terjadinya bencana alam dan bencana sosial" — jadi penggunaannya memang terikat ke peristiwa tanggap darurat, bukan kategori administratif terpisah. Tapi ayat (6)–(7) secara eksplisit **mendelegasikan seluruh kriteria operasional** — termasuk "kriteria keadaan darurat" itu sendiri — ke Peraturan Bupati/Wali Kota masing-masing tentang pengelolaan keuangan desa (yang minimal harus memuat: kriteria bencana alam/sosial, kriteria kegiatan yang dapat dibiayai, kriteria keadaan darurat, kriteria sarana-prasarana layanan dasar, kriteria keadaan mendesak, kriteria masyarakat miskin yang mengalami kedaruratan, dan tata cara penggunaan anggaran). **Artinya tidak ada aturan nasional yang mewajibkan status tanggap darurat kabupaten (ditetapkan BPBD/Bupati) lebih dulu sebelum desa boleh memakai Dana Desa untuk tanggap darurat** — hubungan dua jalur ini sepenuhnya ditentukan Perbup masing-masing kabupaten/kota, dan bisa berbeda antar kabupaten. **Implikasi desain**: skema "Laporan Bencana" OpenKab sebaiknya tetap menyimpan dua status terpisah (bukan satu status gabungan) seperti sudah diusulkan di bagian 5, dengan aturan keterkaitan antar-keduanya bersifat dapat dikonfigurasi per kabupaten — bukan di-hardcode sebagai satu aturan nasional. Validasi Perbup pengelolaan keuangan desa di kabupaten sasaran (lihat gap #6) jadi prasyarat sebelum implementasi detail.
6. **Validasi ke BPBD/Perbup kabupaten sasaran langsung** — *sebagian terjawab untuk Pasaman Barat; Tanah Datar dan Agam tetap tidak konklusif.*
   - **Tanah Datar**: Perda Nomor 9 Tahun 2023 tentang Penanggulangan Bencana tetap tidak bisa diakses (host `jdih.tanahdatar.go.id` timeout di tiga percobaan terpisah). Perbup Nomor 131 Tahun 2021 tentang Tugas dan Fungsi BPBD berhasil dibaca penuh, tapi isinya murni boilerplate SOTK generik (nomenklatur program Kemendagri standar) — tidak memuat formulir data spesifik.
   - **Pasaman Barat**: **Perda Nomor 4 Tahun 2018 tentang Penyelenggaraan Penanggulangan Bencana** berhasil diakses dan dibaca penuh (lihat Sumber) — hasil paling konklusif dari ketiga kabupaten sasaran. Temuan: (a) status bencana (siaga darurat/tanggap darurat/transisi darurat ke pemulihan) **ditetapkan oleh Bupati**, dengan BPBD lebih dulu menyampaikan laporan kondisi bencana kepadanya (Pasal 28) — mengonfirmasi persis alur yang diasumsikan di 02 bagian 4 poin 1; (b) field **"Laporan Situasi Kejadian Bencana"** (Pasal 83 ayat 2) — waktu & lokasi kejadian, penyebab, cakupan wilayah dampak, dampak bencana, upaya penanganan, bantuan diperlukan, kendala dihadapi — sangat dekat dengan field Form KB nasional (bagian 2.2), bukti kuat bahwa kabupaten sasaran memang mengikuti standar nasional alih-alih membuat skema sendiri; (c) kewenangan penanggulangan bencana skala desa/nagari **didelegasikan ke Pemerintah Nagari** (Pasal 8, berdasar UU Desa 6/2014), tapi detail pelimpahannya diserahkan ke Perbup terpisah yang belum ditemukan; (d) **Kelompok Siaga Bencana** dilembagakan di tingkat kecamatan (ditetapkan Camat) dan nagari (ditetapkan Walinagari) — padanan lokal untuk Satgas Destana/Satlinmas di 01; (e) laporan pertanggungjawaban keuangan tanggap darurat punya tenggat eksplisit **3 bulan setelah status tanggap darurat berakhir** (Pasal 84) — lebih longgar dari kaji cepat nasional (1×24 jam) karena ini laporan akhir, bukan laporan awal.
   - **Agam**: tidak berhasil — tiga sumber dicoba dan ketiganya gagal: Peraturan Bupati Agam Nomor 9 Tahun 2020 tentang Pedoman Pengelolaan Belanja Tidak Terduga (kandidat kuat untuk kriteria "keadaan darurat desa" versi Agam per Permendagri 20/2018 Pasal 23 — gap #5) ternyata sudah **tidak berlaku** (digantikan Perbup 25/2020 lalu Perbup 44/2022, belum ditemukan salinannya; halaman detail peraturan.bpk.go.id juga diblokir tantangan Cloudflare); dataset terbuka "Kejadian Bencana di Kabupaten Agam Tahun 2021–2022" di `data.go.id`/`proxyapps.data.go.id` tidak merespons sama sekali dari dua jalur berbeda; artikel Ombudsman Sumbar soal data Posko Tanggap Darurat banjir bandang Agam yang "berantakan" (temuan independen yang akan memperkuat urgensi di [00](00-statistik-bencana-dan-urgensi.md)/[01](01-riset-sistem-dan-pemangku-kepentingan.md) dengan insiden konkret) juga tidak bisa diakses dari `ombudsman.go.id`.
   - Validasi langsung ke BPBD Tanah Datar dan BPBD Agam (atau akses JDIH lokal yang berhasil) masih diperlukan sebelum desain final, termasuk Perbup pengelolaan keuangan desa Agam/Tanah Datar yang relevan untuk menutup gap #5 di kedua kabupaten tersebut.

---

## Sumber

- [01-riset-sistem-dan-pemangku-kepentingan.md](01-riset-sistem-dan-pemangku-kepentingan.md), [02-desain-arsitektur-sistem.md](02-desain-arsitektur-sistem.md) — dasar pemangku kepentingan & arsitektur yang dilanjutkan dokumen ini.
- [Peraturan Kepala BNPB Nomor 8 Tahun 2011 tentang Standardisasi Data Kebencanaan](https://ppid.acehprov.go.id//assets/uploads/3lE1/informasi-publik/obD7/Perka%20BNPB%208-2011%20Standarisasi%20Data%20kebencanaan.pdf) — Form PD/KB/RR (bagian 2.1, 2.2, 2.3).
- *Juklak Standar Data Kejadian dan Dampak Bencana* (turunan Peraturan BNPB No. 1/2023), diakses via [indonesia.unfpa.org](https://indonesia.unfpa.org/sites/default/files/pub-pdf/juklak_standar_data_kejadian_dan_dampak_bencana.pdf) — taksonomi 13 jenis bencana, KIB, ambang batas, Formulir Data Kejadian & Dampak Bencana (bagian 1, 2.2).
- [Peraturan BNPB Nomor 1 Tahun 2023 tentang Satu Data Bencana](https://indonesia.unfpa.org/sites/default/files/pub-pdf/peraturan_bnpb_nomor_1_tahun_2023.pdf) — empat kategori data, peran Produsen Data/Walidata, Forum Satu Data Bencana (bagian 1).
- [Petunjuk Pelaksanaan Pengkajian Cepat pada Keadaan Darurat Bencana, Nomor 3 Tahun 2022](https://bpbd.sukabumikota.go.id/wp-content/uploads/2023/03/SALINAN-Petunjuk-Pelaksanaan-Pengkajian-Cepat-pada-Keadaan-Darurat-Bencana.pdf) — Format-1 s.d. 6, timeline kaji cepat, susunan TRC (bagian 2.2b).
- [Pedoman Pengkajian Kebutuhan Pasca Bencana (Jitupasna), Peraturan Kepala BNPB Nomor 15 Tahun 2011](https://bnpb.go.id/storage/app/media/uploads/migration/pubs/27.pdf) — Formulir 01–12 (bagian 2.3).
- [Peraturan Kepala BNPB Nomor 7 Tahun 2012 tentang Pedoman Pengelolaan Data dan Informasi Bencana Indonesia](https://bnpb.go.id/storage/app/media/uploads/24/peraturan-kepala/2012/perka-7-tahun-2012.pdf) — tata kerja & granularitas DIBI berjenjang (bagian 1.5).
- [Keputusan Menteri Desa PDTT Nomor 71 Tahun 2021 tentang Panduan Penanganan Bencana di Desa](https://assets.kanaldesa.com/2022-11/Kepmendesa-71-2021-Pedoman%20Penanganan%20Bencana%20Desa.pdf) (salinan via kanaldesa.com — dokumen resmi tidak dapat diakses langsung dari `jdih.kemendesa.go.id`) — siklus penanganan bencana desa, penggunaan Dana Desa, laporan tanggap darurat ke Bupati/Kemendesa PDTT, kelompok rentan (bagian 2.4).
- Dokumentasi API PetaBencana.id: [Open API](https://docs.petabencana.id/routes), [feeds](https://docs.petabencana.id/master-1/routes/feeds), [crowdsourced reports](https://docs.petabencana.id/master-1/routes/crowdsourced-reports), [Authenticated API](https://docs.petabencana.id/authenticated-api), [kartu laporan](https://docs.petabencana.id/authenticated-api/kartu-laporan), [supported hazards](https://docs.petabencana.id/master-1/general/supported-hazards) — bagian 4.5.
- BNPB DIBI (`data.bnpb.go.id`, CKAN API) — dipakai sebelumnya untuk [00-statistik-bencana-dan-urgensi.md](00-statistik-bencana-dan-urgensi.md); konteks skema agregat di bagian 4.7.
- [Peraturan Menteri Dalam Negeri Nomor 20 Tahun 2018 tentang Pengelolaan Keuangan Desa](https://peraturan.bpk.go.id/Download/131060/Permendagri%20Nomor%2020%20Tahun%202018.pdf) — Pasal 23 (dasar hukum belanja tak terduga Dana Desa untuk tanggap darurat & pendelegasian kriteria ke Perbup) (gap #5).
- [Juklak BNPB Nomor 9 Tahun 2023 tentang Pengelolaan Data dan Informasi Pengungsi Terpilah pada Keadaan Darurat Bencana](https://indonesia.unfpa.org/sites/default/files/pub-pdf/bnpb_juklak_no_9_2023_data_terpilah.pdf) — breakdown kelompok rentan level keempat, khusus manajemen pengungsian (gap #4).
- [Peraturan Bupati Tanah Datar Nomor 131 Tahun 2021 tentang Tugas dan Fungsi BPBD](https://peraturan.bpk.go.id/Download/194304/Perbup%20131%20Th%202021%20Tusi%20BPBD.pdf) — dibaca untuk validasi lokal (gap #6); isinya boilerplate SOTK generik, tidak memuat formulir data spesifik.
- [Peraturan Daerah Kabupaten Pasaman Barat Nomor 4 Tahun 2018 tentang Penyelenggaraan Penanggulangan Bencana](https://peraturan.bpk.go.id/Download/83041/Perda%20Kab.%20Pasbar%20Nomor%204%20Tahun%202018.pdf) — validasi lokal paling konklusif dari ketiga kabupaten sasaran: alur penetapan status oleh Bupati, field laporan situasi kejadian, delegasi kewenangan ke nagari, Kelompok Siaga Bencana (gap #6).
- [Undang-Undang Nomor 24 Tahun 2007 tentang Penanggulangan Bencana](https://jdih.esdm.go.id/common/dokumen-external/uu-24-2007.pdf) — Pasal 33–56 (Bab VII, Tahapan): definisi & dasar hukum tiga tahap siklus penanggulangan bencana dan siapa berwenang menetapkan status darurat (bagian 1.0); Pasal 26–27 (Bab V, Hak dan Kewajiban Masyarakat): dasar hukum pelaporan warga bersifat informal, bukan kewajiban laporan terstruktur (bagian 3.1).
- [Peraturan Menteri Komunikasi dan Informatika Nomor 10 Tahun 2016 tentang Layanan Nomor Tunggal Panggilan Darurat (112)](https://jdih.komdigi.go.id/produk_hukum/view/id/539/t/peraturan-menteri-komunikasi-dan-informatika-nomor-10-tahun-2016-tanggal-15-juli-2016) — Pasal 4 ayat 2 (7 kategori kejadian) & Pasal 15 ayat 2 huruf d (field minimal panggilan darurat: nomor, lokasi, waktu) — preseden nasional field minimal pelaporan warga langsung (bagian 3.1).
