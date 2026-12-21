# Build Frontend OpenKab

Panduan memasang dependensi frontend dan membangun aset Vite.

## Prasyarat

- Node.js dan npm (versi yang sama dengan yang dipakai tim, lihat `package.json`)
- PHP 8.4 dan Composer untuk dependensi backend

## Langkah

Jalankan dari root repo:

```bash
composer install
npm install --ignore-scripts

# Bundle default (layout admin / app.js) -> public/build
npm run build

# Bundle web (openkab.css, main.js, admin.css, admin.js) -> public/build-web
npm run build-web
```

Setelah build, jalankan `php artisan config:cache` (atau `php artisan config:clear`) bila environment memakai config cache, karena `config/adminlte.php` membaca manifest `public/build-web/manifest.json` saat config dimuat.

## Mengapa `--ignore-scripts`

`npm install` tanpa opsi tersebut gagal dengan pesan:

```
npm error path .../node_modules/summernote
npm error command sh -c husky install
npm error sh: 1: husky: not found
```

Penyebabnya:

- `summernote@0.8.20` adalah dependensi dari `admin-lte@3.2.0`.
- Paket `summernote` menjalankan skrip install `husky install`. Skrip itu hanya ada di repo pengembangan summernote untuk memasang git hook, dan tidak berguna untuk pemakai paket.
- `husky` tidak ikut terpasang sebagai dependensi di proyek ini, sehingga perintah tidak ditemukan dan instalasi berhenti.

Opsi `--ignore-scripts` melewati semua skrip install, termasuk skrip install paket lain. Dalam kondisi repo saat ini, build default dan build web berhasil dengan opsi ini. Bila di kemudian hari ada paket lain yang membutuhkan skrip install, jalankan ulangnya dengan:

```bash
npm rebuild <nama-paket>
```

## Catatan versi

- `admin-lte` dipin ke `3.2.0`. Markup admin masih memakai class AdminLTE 3 (`main-sidebar`, `nav-sidebar`, dst.). Jangan menaikkan ke `^4` tanpa migrasi markup, karena tampilan admin akan rusak.
- Membangun ulang `public/build` menghasilkan berkas dengan nama hash baru. Commit hasil build hanya bila memang ingin memperbarui aset yang dipakai produksi.
