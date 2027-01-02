# Feature Specification: Peta Lokasi Laporan Bencana (Warga)

**Feature Branch**: `2509-peta-lokasi-bencana` *(nomor provisional — melanjutkan urutan 2502–2508, belum diverifikasi terhadap slot yang mungkin sudah dipakai branch/PR lain)*
**Created**: 2027-01-02
**Status**: Draft
**Input**: User description: "Di OpenKab, pengguna ingin dapat melihat lokasi laporan bencana di peta. Artinya, harus ada tombol pada daftar laporan bencana (`2508-pelaporan-warga-tanggap-darurat`) untuk melihat satu, beberapa, atau seluruh laporan di peta. Slice ini dibuat terpisah dari 2508 (yang sudah direncanakan/diimplementasikan/PR) karena merupakan kapabilitas baru yang berdiri sendiri (sejalan dengan label 'slice 1' pada 2508) dan mengikuti pola teknis peta yang sudah dipakai di `2507-peta-gabungan-dashboard`, alih-alih memperkenalkan pustaka peta baru. Field `koordinat` sudah tersedia di kontrak API 2508 (`data-model.md`, `contracts/laporan-bencana-api.md`) — sengaja di luar skop wajib FR-003 pada slice 1, sekarang direalisasikan di sini. Notifikasi terkait laporan bencana (baik yang sudah ada di 2508 maupun kemungkinan notifikasi baru terkait peta) secara eksplisit TIDAK termasuk slice ini — dipisahkan, akan menjadi slice lain di masa depan bila diperlukan. Tambahan setelah draf awal: setiap titik di peta harus berlabel agar pengguna tahu laporan mana yang dirujuk; popup titik harus menampilkan informasi lebih detail, bukan hanya ringkasan minimal; dan peta harus menampilkan batas wilayah kabupaten serta desa supaya mudah mengenali desa/kabupaten tempat kejadian."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Melihat lokasi satu laporan di peta (Priority: P1)

Sebagai BPBD/Pusdalops-PB kabupaten, saya mengeklik tombol "Lihat di peta" pada satu baris laporan di daftar (atau di halaman detailnya), lalu melihat peta terbuka dengan titik berlabel pada lokasi laporan tersebut, dikelilingi batas wilayah kabupaten/desa sebagai konteks, sehingga saya langsung paham laporan mana yang sedang dilihat dan di desa/kabupaten mana kejadian itu berada, tanpa perlu menghitung sendiri dari nama desa/kecamatan.

**Why this priority**: Ini nilai minimum yang berdiri sendiri — satu titik berlabel dan berkonteks wilayah di peta sudah menjawab kebutuhan inti "lihat lokasi di peta" tanpa bergantung pada kapabilitas pilih-banyak atau lihat-semua.

**Independent Test**: Dapat diuji dengan membuka daftar laporan, mengeklik "Lihat di peta" pada satu baris berkoordinat, dan memverifikasi peta terbuka berpusat pada titik tersebut dengan label jenis bencana yang terlihat langsung, batas wilayah kabupaten/desa tampil sebagai lapisan latar, dan popup detail saat titik diklik.

**Acceptance Scenarios**:

1. **Given** sebuah laporan terverifikasi memiliki koordinat, **When** tombol "Lihat di peta" pada baris laporan tersebut diklik, **Then** peta terbuka menampilkan satu titik berlabel pada lokasi laporan, berpusat dan di-zoom ke titik tersebut, disertai batas wilayah kabupaten dan desa sebagai lapisan latar.
2. **Given** sebuah titik ditampilkan di peta, **When** titik dilihat tanpa diklik, **Then** titik menampilkan label singkat yang terlihat langsung (mis. jenis bencana) sehingga laporan dapat dikenali tanpa harus mengeklik.
3. **Given** titik pada peta diklik/disorot, **When** interaksi terjadi, **Then** popup menampilkan informasi rinci laporan: jenis bencana, lokasi lengkap (desa/kecamatan/kabupaten), waktu kejadian, rincian ringkasan korban (meninggal, hilang, luka berat, luka ringan, mengungsi, terdampak), status, dan — bila tersedia — satu foto dokumentasi sebagai pratinjau, beserta tautan ke halaman detail laporan lengkap.
4. **Given** sebuah laporan tidak memiliki koordinat (`koordinat` kosong), **When** baris laporan tersebut ditampilkan di daftar, **Then** tombol "Lihat di peta" MUST tidak aktif/tidak tersedia untuk baris tersebut, disertai keterangan singkat (mis. "lokasi belum tersedia").
5. **Given** sebuah laporan memiliki nilai `koordinat` yang terisi tapi tidak valid (mis. di luar rentang lat/lng yang sah) atau berada di luar batas wilayah kabupaten aktif meski `kabupaten_id`-nya cocok, **When** tombol "Lihat di peta" pada laporan tersebut diklik, **Then** sistem MUST menampilkan keterangan "lokasi tidak valid" alih-alih peta kosong, peta rusak, atau galat.

---

### User Story 2 - Melihat seluruh laporan terverifikasi sekaligus di peta (Priority: P2)

Sebagai BPBD/Pusdalops-PB kabupaten, saya mengeklik tombol "Lihat semua di peta" pada halaman daftar, lalu melihat satu peta berisi seluruh laporan terverifikasi kabupaten saya yang memiliki koordinat — masing-masing berlabel dan diletakkan di atas batas wilayah kabupaten/desa — sehingga saya mendapat gambaran sebaran kejadian secara menyeluruh sekaligus tahu persis desa mana saja yang terdampak, bukan satu per satu.

**Why this priority**: Nilai tambah signifikan dibanding US1 (sebaran vs titik tunggal), tapi US1 saja sudah memberi nilai berguna — jadi "lihat semua" adalah penguatan, bukan penggerak inti.

**Independent Test**: Dapat diuji dengan membuka daftar laporan yang memiliki beberapa laporan berkoordinat, mengeklik "Lihat semua di peta", dan memverifikasi seluruh laporan berkoordinat milik kabupaten aktif tampil sebagai titik berlabel pada satu peta di atas batas wilayah kabupaten/desa (laporan tanpa koordinat dan laporan kabupaten lain tidak ikut tampil).

**Acceptance Scenarios**:

1. **Given** terdapat beberapa laporan terverifikasi berkoordinat di kabupaten aktif, **When** tombol "Lihat semua di peta" diklik, **Then** peta menampilkan satu titik berlabel untuk setiap laporan tersebut di atas batas wilayah kabupaten/desa, mencakup seluruh hasil (tidak dibatasi oleh halaman/paginasi daftar yang sedang dilihat).
2. **Given** titik-titik berdekatan pada zoom rendah, **When** peta ditampilkan, **Then** titik dikelompokkan menjadi klaster yang menampilkan jumlah (bukan label individual yang tumpang tindih), dan dapat dibuka ke titik individual berlabel saat diperbesar.
3. **Given** tidak ada satu pun laporan terverifikasi yang memiliki koordinat, **When** tombol "Lihat semua di peta" diklik, **Then** peta menampilkan keterangan "belum ada titik lokasi untuk ditampilkan" (batas wilayah tetap boleh tampil sebagai konteks), bukan peta kosong tanpa penjelasan.

---

### User Story 3 - Memilih beberapa laporan tertentu untuk dilihat bersama di peta (Priority: P3)

Sebagai BPBD/Pusdalops-PB kabupaten, saya menandai beberapa laporan tertentu di daftar (mis. laporan-laporan dari satu kecamatan yang sedang saya pantau) lalu mengeklik "Lihat terpilih di peta", sehingga saya bisa membandingkan sebaran hanya untuk laporan yang relevan bagi saya saat itu, tanpa titik lain yang mengganggu.

**Why this priority**: Penyempurnaan dari US2 (menyaring sebaran "semua" menjadi subset yang relevan); nilainya nyata tapi US1+US2 saja sudah menuntaskan kebutuhan inti "lihat lokasi di peta".

**Independent Test**: Dapat diuji dengan menandai dua atau lebih laporan berkoordinat di daftar, mengeklik "Lihat terpilih di peta", dan memverifikasi hanya titik-titik laporan yang ditandai yang tampil di peta (masing-masing tetap berlabel dan di atas batas wilayah).

**Acceptance Scenarios**:

1. **Given** pengguna menandai satu atau lebih laporan berkoordinat di daftar, **When** tombol "Lihat terpilih di peta" tersedia, **Then** tombol tersebut hanya muncul/aktif saat minimal satu laporan ditandai.
2. **Given** minimal satu laporan ditandai, **When** "Lihat terpilih di peta" diklik, **Then** peta menampilkan hanya titik-titik berlabel milik laporan yang ditandai, tidak termasuk laporan lain yang tidak ditandai.
3. **Given** pengguna menandai sebuah laporan yang ternyata tidak memiliki koordinat, **When** laporan tersebut ditandai, **Then** laporan tersebut MUST tidak dapat ditandai untuk dilihat di peta (konsisten dengan US1 — kontrol tidak aktif untuk laporan tanpa koordinat).

---

### Edge Cases

- Laporan tanpa koordinat (`koordinat` kosong di kontrak 04 §2) → tombol/penandaan "lihat di peta" untuk laporan tersebut tidak aktif; laporan tersebut tidak pernah muncul sebagai titik di peta manapun (satu, terpilih, atau semua).
- Seluruh laporan terverifikasi kabupaten aktif tidak memiliki koordinat → tombol "Lihat semua di peta" tetap ada, tapi peta menampilkan keterangan "belum ada titik lokasi untuk ditampilkan" saat diklik; batas wilayah tetap boleh tampil sebagai konteks.
- `LaporanBencanaApiService` tidak tersedia/timeout saat tampilan peta dibuka → pesan "Data sementara tidak tersedia" tampil, kerangka halaman tetap utuh (pola sama dengan FR-010 di 2508 dan FR-016 di 2507) — bukan halaman error.
- Data batas wilayah kabupaten/desa gagal dimuat atau tidak lengkap untuk sebagian wilayah → titik laporan tetap tampil dan berfungsi normal (label, klaster, popup) tanpa bergantung pada keberhasilan memuat batas wilayah; bagian batas wilayah yang gagal cukup tidak tergambar, tidak menggagalkan seluruh peta.
- Banyak laporan berdekatan (satu desa/kecamatan terdampak bersamaan) → dikelompokkan (klaster) agar label tidak saling tumpang tindih, sama pola `2507-peta-gabungan-dashboard`.
- Foto dokumentasi pada popup gagal dimuat → popup tetap menampilkan seluruh informasi teks lain dengan placeholder untuk bagian foto, bukan menggagalkan seluruh popup (pola sama dengan penanganan dokumentasi di halaman detail 2508).
- Volume laporan tinggi saat "Lihat semua di peta" dipakai (skenario banjir multi-desa, lihat SC-005 di 2508) → peta tetap lancar digeser/diperbesar, tidak macet, termasuk saat batas wilayah dan label titik individual ditampilkan bersamaan.
- Laporan dari kabupaten lain (deployment OpenDesa SiapPakai lintas kabupaten) → tidak pernah muncul di peta manapun di slice ini, karena sudah difilter oleh `kabupaten_id` di `LaporanBencanaApiService` (FR-013 di 2508) yang dipakai ulang di sini.
- Laporan memiliki nilai `koordinat` yang terisi tapi tidak valid (mis. lat/lng di luar rentang yang sah, atau lat/lng tertukar) → titik tersebut dilewati (tidak digambar) pada "Lihat semua di peta"/"Lihat terpilih di peta" tanpa menggagalkan titik lain yang valid, konsisten dengan penanganan koordinat tidak valid di `2507-peta-gabungan-dashboard`; pada "Lihat di peta" satu laporan (US1), tampilkan keterangan "lokasi tidak valid" alih-alih peta kosong/rusak.
- Laporan memiliki `kabupaten_id` yang cocok dengan kabupaten aktif (lolos filter FR-013 di 2508), tapi nilai `koordinat`-nya secara geografis jatuh di luar batas wilayah kabupaten tersebut (mis. akibat kesalahan input di level desa/GPS) → diperlakukan sama seperti koordinat tidak valid di atas: dilewati pada tampilan gabungan, keterangan "lokasi tidak valid" pada tampilan satu laporan. Deteksi ini bergantung pada data batas wilayah (FR-005) sudah termuat — bila batas wilayah sendiri gagal dimuat (lihat edge case di atas), titik tersebut tetap ditampilkan apa adanya (tidak bisa divalidasi, bukan berarti tidak valid).
- Pengguna tanpa izin `laporan-bencana-read` mengakses tampilan peta langsung lewat URL → ditolak, sama seperti akses daftar/detail di 2508.
- Pengguna menandai laporan untuk "lihat terpilih di peta" lalu daftar dimuat ulang (mis. pindah halaman paginasi) → penandaan adalah state sementara tampilan saat itu, boleh hilang saat berpindah konteks (lihat Assumptions) — bukan kegagalan yang perlu ditangani sebagai galat.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem MUST menampilkan tombol "Lihat di peta" pada setiap baris daftar laporan (dari `2508-pelaporan-warga-tanggap-darurat`) yang memiliki koordinat; mengekliknya MUST membuka tampilan peta berpusat pada titik lokasi laporan tersebut.
- **FR-002**: Baris laporan yang tidak memiliki koordinat (`koordinat` kosong, lihat kontrak 04 §2) MUST TIDAK menampilkan kontrol "lihat di peta" yang aktif; baris tersebut MUST disertai keterangan singkat bahwa lokasi belum tersedia.
- **FR-003**: Sistem MUST menyediakan tombol "Lihat semua di peta" pada halaman daftar yang, saat diklik, menampilkan satu peta berisi seluruh laporan terverifikasi kabupaten aktif yang memiliki koordinat — mencakup seluruh hasil yang cocok dengan filter kabupaten aktif (FR-013 di 2508), tidak dibatasi oleh paginasi daftar (FR-011 di 2508).
- **FR-004**: Sistem MUST menyediakan mekanisme penandaan (centang) per baris pada daftar dan tombol "Lihat terpilih di peta" yang hanya muncul/aktif saat minimal satu laporan berkoordinat ditandai; mengekliknya MUST membuka tampilan peta yang hanya berisi titik-titik laporan yang ditandai.
- **FR-005**: Seluruh tampilan peta (FR-001, FR-003, FR-004) MUST menampilkan basemap disertai lapisan batas wilayah administratif kabupaten dan desa, sehingga posisi setiap titik laporan dapat dikaitkan secara visual dengan desa/kabupaten tempatnya berada.
- **FR-006**: Tampilan peta (pada FR-001, FR-003, FR-004) MUST mengelompokkan (klaster) titik yang berdekatan pada zoom rendah, menampilkan jumlah titik pada klaster, dan dapat dibuka ke titik individual saat diperbesar — mengikuti pola klaster yang sudah dipakai di `2507-peta-gabungan-dashboard`.
- **FR-007**: Setiap titik individual (di luar klaster) MUST menampilkan label singkat yang terlihat langsung tanpa perlu diklik/disorot (minimal jenis bencana), agar pengguna dapat membedakan titik satu dengan lainnya sekilas; label individual MUST TIDAK ditampilkan tumpang tindih pada klaster — klaster cukup menampilkan jumlah titik sampai diperbesar ke titik individual (FR-006).
- **FR-008**: Mengeklik atau menyorot satu titik pada peta MUST menampilkan popup berisi informasi rinci laporan tersebut: jenis bencana, lokasi lengkap (desa/kecamatan/kabupaten), waktu kejadian, rincian ringkasan korban (meninggal, hilang, luka berat, luka ringan, mengungsi, terdampak — kontrak 04 §2), status, satu foto dokumentasi sebagai pratinjau bila tersedia, dan tautan langsung ke halaman detail laporan lengkap (2508).
- **FR-009**: Saat tidak ada satu pun titik berkoordinat yang cocok untuk ditampilkan (baik karena tidak ada laporan berkoordinat sama sekali, maupun karena penandaan kosong), tampilan peta MUST menampilkan keterangan "belum ada titik lokasi untuk ditampilkan", bukan peta kosong tanpa penjelasan; lapisan basemap dan batas wilayah (FR-005) tetap boleh tampil sebagai konteks.
- **FR-010**: Ketika `LaporanBencanaApiService` tidak dapat menjangkau database gabungan (timeout/tidak tersedia) saat tampilan peta dibuka, sistem MUST menampilkan pesan "Data sementara tidak tersedia" dan MUST NOT menampilkan halaman error/stack trace (pola sama FR-010 di 2508).
- **FR-011**: Kegagalan memuat sebagian atau seluruh data batas wilayah (FR-005) MUST TIDAK menggagalkan tampilan titik laporan, label, klaster, maupun popup — bagian batas wilayah yang gagal dimuat cukup tidak tergambar.
- **FR-012**: Akses ke seluruh tampilan peta pada fitur ini MUST dibatasi oleh permission `laporan-bencana-read` yang sama dipakai di 2508 — fitur ini MUST TIDAK menambah permission baru; pengguna tanpa izin tersebut MUST TIDAK melihat kontrol "lihat di peta" dan MUST ditolak bila mengakses tampilan peta langsung lewat URL.
- **FR-013**: Fitur ini MUST bersifat read-only — tidak ada aksi mengubah data laporan, status, maupun koordinat dari tampilan peta manapun di slice ini.
- **FR-014**: Tampilan peta MUST membaca koordinat dan data ringkasan laporan dari respons `LaporanBencanaApiService` yang sama dipakai daftar/detail di 2508 — fitur ini MUST TIDAK menambah tabel baru di OpenKab untuk data laporan bencana (konsisten dengan FR-001 di 2508); penandaan/pilihan laporan (FR-004) MUST berupa state tampilan sementara, bukan data yang disimpan.
- **FR-015**: Notifikasi dalam bentuk apa pun (baik notifikasi laporan baru yang sudah ada di 2508, maupun kemungkinan notifikasi baru terkait peta) MUST TIDAK termasuk dalam slice ini.
- **FR-016**: Tampilan peta pada "Lihat semua di peta" (FR-003) MUST tetap dapat dipakai (lancar digeser/diperbesar, klaster terbentuk benar) dengan jumlah titik setara beban uji di 2508 (300 laporan, lihat SC-005 di 2508), termasuk saat label titik individual dan batas wilayah ditampilkan bersamaan.
- **FR-017**: Sistem MUST memvalidasi nilai `koordinat` sebelum digambar di peta manapun (FR-001/FR-003/FR-004): koordinat yang tidak valid (di luar rentang lat/lng yang sah, atau nilai yang secara jelas tertukar) MUST TIDAK digambar sebagai titik. Pada "Lihat semua di peta"/"Lihat terpilih di peta", titik tak-valid tersebut MUST dilewati tanpa menggagalkan tampilan titik lain yang valid; pada "Lihat di peta" satu laporan (FR-001) yang koordinatnya tak-valid, sistem MUST menampilkan keterangan "lokasi tidak valid" alih-alih peta kosong/rusak.
- **FR-018**: Selain validasi rentang (FR-017), sistem MUST memperlakukan koordinat yang secara geografis berada di luar batas wilayah kabupaten aktif (FR-005) — meski `kabupaten_id` laporannya cocok — dengan cara yang sama seperti koordinat tidak valid (FR-017): dilewati pada tampilan gabungan, keterangan "lokasi tidak valid" pada tampilan satu laporan. Pemeriksaan ini MUST TIDAK dilakukan (titik ditampilkan apa adanya) ketika data batas wilayah sendiri gagal dimuat (FR-011) — tidak ada batas berarti tidak ada dasar untuk menilai "di luar batas".

### Key Entities *(include if feature involves data)*

- **Titik Lokasi Laporan**: Representasi baca untuk peta, diturunkan dari entitas Laporan Bencana (2508) — memakai field `koordinat` {lat, lng} dari kontrak 04 §2 dipasangkan dengan field yang sudah tersedia di 2508 (jenis bencana, lokasi, waktu kejadian, ringkasan korban lengkap, status, dokumentasi) untuk ditampilkan sebagai label dan popup. OpenKab tidak menyimpan salinan lokal — dibaca langsung dari respons `LaporanBencanaApiService` yang sama dipakai 2508.
- **Batas Wilayah (Kabupaten/Desa)**: Lapisan referensi geografis statis (poligon batas administratif) yang ditampilkan sebagai konteks di belakang titik laporan — bukan data laporan bencana, dan bukan data yang dimiliki/dikelola oleh slice ini; sumber data persisnya (reuse kapabilitas batas wilayah yang sudah ada, mis. pola `2507-peta-gabungan-dashboard`, atau sumber wilayah lain milik OpenKab) ditentukan saat `/speckit.plan`.
- **Penandaan Laporan (state sementara tampilan)**: Kumpulan id laporan yang ditandai pengguna lewat kontrol centang (FR-004) untuk dilihat bersama di peta — berlaku hanya pada sesi/tampilan saat itu, tidak disimpan permanen, tidak memerlukan tabel atau kolom baru.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% laporan berkoordinat valid pada daftar menampilkan kontrol "lihat di peta" yang aktif; 0% laporan tanpa koordinat menampilkan kontrol tersebut sebagai aktif.
- **SC-002**: "Lihat semua di peta" menampilkan 100% laporan terverifikasi berkoordinat milik kabupaten aktif dalam satu tampilan; 0% laporan dari kabupaten lain ikut tampil.
- **SC-003**: Dengan dataset uji 300 laporan berkoordinat (mengikuti beban uji SC-005 di 2508), peta tetap dapat digeser/diperbesar tanpa macet berarti, sejalan dengan capaian kelancaran yang sudah dibuktikan di `2507-peta-gabungan-dashboard` SC-001.
- **SC-004**: Saat database gabungan tidak tersedia disimulasikan, 100% percobaan membuka tampilan peta menampilkan pesan "Data sementara tidak tersedia" dengan kerangka halaman utuh; 0% menampilkan halaman error.
- **SC-005**: 100% pengguna tanpa izin `laporan-bencana-read`, pada seluruh skenario pengujian akses, tidak dapat melihat kontrol "lihat di peta" maupun mengakses tampilan peta manapun lewat URL langsung.
- **SC-006**: 100% titik individual (di luar klaster) yang tampil di peta menampilkan label yang terlihat langsung tanpa diklik, dan 100% titik yang diklik/disorot menampilkan popup berisi seluruh informasi rinci pada FR-008.
- **SC-007**: Pada pengujian dengan data uji yang mencakup beberapa kabupaten/desa bertetangga, 100% peninjau uji dapat dengan benar mengenali desa/kabupaten tempat suatu titik berada hanya dari tampilan batas wilayah, tanpa membuka popup.
- **SC-008**: Seluruh kriteria penerimaan user story 1–3 dipenuhi dan direview sebelum dinyatakan selesai.
- **SC-009**: Pada dataset uji yang menyertakan koordinat tidak valid (di luar rentang lat/lng) dan koordinat yang jatuh di luar batas kabupaten aktif, 0% dari titik-titik tersebut tergambar sebagai titik di peta manapun; 100% kasus tersebut ditangani secara anggun (dilewati pada tampilan gabungan, atau keterangan "lokasi tidak valid" pada tampilan satu laporan) — 0% menampilkan peta rusak/galat.

## Assumptions

- Fitur ini dibangun di atas (depends on) `2508-pelaporan-warga-tanggap-darurat` yang sudah direncanakan/diimplementasikan (daftar, detail, permission `laporan-bencana-read`, `LaporanBencanaApiService`) — spec 2508 sendiri MUST TIDAK dimodifikasi oleh slice ini; slice ini hanya menambah kontrol dan tampilan peta baru yang memanggil layanan yang sama.
- Field `koordinat` {lat, lng} sudah ada di kontrak 04 §2 dan `data-model.md` milik 2508 (ditandai "untuk tampilan peta jika ada, di luar skop wajib FR-003" pada slice 1) — slice ini yang merealisasikan pemakaiannya; nilainya dapat `null` untuk sebagian laporan (lihat Edge Cases).
- Notifikasi — baik yang sudah ada di 2508 maupun kemungkinan notifikasi baru terkait peta (mis. "ada laporan baru muncul di peta") — secara eksplisit dipisahkan dari slice ini atas keputusan pemilik produk saat spesifikasi ini dibuat; akan menjadi slice terpisah bila/ketika diperlukan.
- Teknologi dan pustaka peta (basemap, klaster, label, popup) mengikuti pola yang sudah dipakai dan terbukti pada `2507-peta-gabungan-dashboard` — tidak memperkenalkan pustaka peta baru; pustaka/versi persisnya ditentukan ulang saat `/speckit.plan`, bukan bagian dari spesifikasi ini.
- Sumber data batas wilayah kabupaten/desa (FR-005) belum final pada tingkat spesifikasi ini — kemungkinan besar memakai ulang kapabilitas batas wilayah yang sudah terbukti di `2507-peta-gabungan-dashboard` (boundary/poligon dari payload data gabungan), tapi dapat juga memakai sumber wilayah lain milik OpenKab bila lebih sesuai; keputusan teknis ini diselesaikan saat riset `/speckit.plan`, bukan memengaruhi kriteria penerimaan pengguna (batas wilayah tetap harus tampil dan membantu identifikasi desa/kabupaten, terlepas dari sumbernya).
- "Lihat semua di peta" mencakup seluruh hasil yang cocok dengan filter `kabupaten_id` aktif (FR-013 di 2508), mengabaikan batas paginasi daftar (FR-011 di 2508) — peta memuat keseluruhan himpunan hasil, bukan hanya halaman yang sedang dilihat pengguna.
- Mekanisme penandaan (centang) untuk "lihat terpilih di peta" adalah state tampilan sementara di sisi pengguna saat itu — boleh hilang saat berpindah halaman/konteks tanpa dianggap kegagalan; tidak perlu disimpan lintas sesi.
- Fitur ini tetap read-only, sama seperti 2508 — tidak ada aksi menulis atau mengubah data laporan, status, maupun koordinat dari tampilan peta manapun.
- Validasi rentang koordinat (FR-017) adalah pemeriksaan sederhana (lat/lng dalam rentang sah) yang tidak bergantung pada data apa pun selain nilai `koordinat` itu sendiri; validasi "di luar batas kabupaten" (FR-018) secara inheren bergantung pada data batas wilayah dari FR-005 sudah berhasil termuat — keduanya independen satu sama lain dan ditangani dengan cara yang sama dari sisi pengguna ("lokasi tidak valid"/titik dilewati), meski mekanismenya berbeda.
