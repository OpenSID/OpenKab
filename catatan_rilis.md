Di rilis ini, versi 2611.0.2 berisi penambahan dan perbaikan yang diminta pengguna.

#### Penambahan Fitur

1. [#1320](https://github.com/OpenSID/OpenKab/issues/1320) Tambahkan user akses khusus mengelola data tertentu dari dataspasial.
2. [#1324](https://github.com/OpenSID/OpenKab/issues/1324) Tambahkan fungsi reset password pada pengguna.
3. [#1326](https://github.com/OpenSID/OpenKab/issues/1326) Halaman "Status Desa": nonaktifkan/aktifkan pengisian Data Spasial per desa. 
4. [#882](https://github.com/OpenSID/OpenKab/issues/882) Penambahan Statistik Prodeskel.
5. [#1006](https://github.com/OpenSID/OpenKab/issues/1006) Hapus fungsi kondisi menu data presisi yang memeriksa ketersediaan modul di OpenSID.
6. [#1344](https://github.com/OpenSID/OpenKab/issues/1344) Identitas versi build (commit, waktu build) dan diagnosis cache di Pengaturan > Aplikasi, serta perintah `openkab:build-info`, `openkab:diagnosa-cache`, dan `openkab:cek-aset` untuk pemeriksaan pasca-deploy.

#### Perbaikan BUG

1. [#1329](https://github.com/OpenSID/OpenKab/issues/1329) Fix: Listener tidak terdaftar (sidebar hilang) pada tenant multisite dengan folder app di-symlink.
2. [#1331](https://github.com/OpenSID/OpenKab/issues/1331) Error "headers already sent" pada logo identitas karena helper ambilBerkas() memanggil readfile().
3. [#1342](https://github.com/OpenSID/OpenKab/issues/1342) Hapus cache proxy API (`/api-proxy/clear-cache`) kini wajib DELETE + izin pengaturan aplikasi dan hanya menghapus cache proxy, tidak lagi seluruh cache aplikasi.
4. [#1350](https://github.com/OpenSID/OpenKab/issues/1350) Fix: Typo header kolom "Jumlah Peserta" pada tabel Penerima Bantuan.

#### Perubahan Teknis

1. [#961](https://github.com/OpenSID/OpenKab/issues/961) [SECURITY] Audit dan Refactor Raw SQL Query – Parameter Binding Wajib!.
2. [#967](https://github.com/OpenSID/OpenKab/issues/967) [SECURITY] Proteksi .env & Konfigurasi Variabel Lingkungan (Sensitive Infromation Exposure).
3. [#959](https://github.com/OpenSID/OpenKab/issues/959) [SECURITY] Perbaikan & Hardening Validasi File Upload untuk Cegah Webshell/RCE.
4. [#1340](https://github.com/OpenSID/OpenKab/issues/1340) fix(asset): fingerprint aset non-Vite agar tidak tertahan cache 30 hari.
5. [#1341](https://github.com/OpenSID/OpenKab/issues/1341) Fix: batasi host dan atur Cache-Control pada /image-proxy.
6. [#1343](https://github.com/OpenSID/OpenKab/issues/1343) CI memeriksa `public/build` dan `public/build-web` sesuai `package-lock.json` dan sumber, serta aset Vite ber-hash dikirim dengan `Cache-Control: public, max-age=31536000, immutable` (Apache).
7. [#1328](https://github.com/OpenSID/OpenKab/issues/1328) [SECURITY] Pembaruan dependensi Composer dan NPM untuk menutup alert Dependabot (Laravel, Carbon, Yajra DataTables, Guzzle, OpenSpout, Symfony, Vite, Terser).