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

#### Perubahan Teknis


