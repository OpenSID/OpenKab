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

Opsi `--ignore-scripts` melewati semua skrip install. Dalam kondisi repo saat ini, build default dan build web berhasil dengan opsi ini. Daftar skrip yang terlewati dan efeknya:

| Paket | Skrip | Efek bila dilewati |
|-------|-------|--------------------|
| `summernote` (dari `admin-lte`) | `husky install` | Tidak ada. Proyek ini tidak memakai git hook (tidak ada `.husky`, `core.hooksPath` kosong, `husky` dan `lint-staged` tidak ada di `package.json`). Melewatinya juga mencegah husky menulis `core.hooksPath` ke repo git induk. |
| `admin-lte` | `npm run plugins` | Tidak ada untuk aplikasi. Skrip hanya menyalin berkas ke `node_modules/admin-lte/plugins`, dan tidak ada kode yang merujuk folder itu. |
| `msw` | `init` (lewat `postinstall`) | Tidak ada. Berkas `public/mockServiceWorker.js` yang ter-track sudah identik dengan `node_modules/msw/lib/mockServiceWorker.js` (msw 2.14.6). Bila versi msw dinaikkan, salin ulang dengan `npx msw init public --save`. |
| `@fortawesome/fontawesome-free` | `attribution.js` | Tidak ada untuk build. Skrip hanya mencetak atribusi. |
| `@parcel/watcher` | `build-from-source` | Build tidak memakainya. **Belum diuji** untuk `npm run dev`. |

Bila di kemudian hari ada paket yang ternyata membutuhkan skrip install, jalankan ulangnya dengan:

```bash
npm rebuild <nama-paket>
```

## Catatan versi

- `admin-lte` dipin ke `3.2.0`. Markup admin masih memakai class AdminLTE 3 (`main-sidebar`, `nav-sidebar`, dst.). Jangan menaikkan ke `^4` tanpa migrasi markup, karena tampilan admin akan rusak.
- Membangun ulang `public/build` menghasilkan berkas dengan nama hash baru bila isinya berubah. Setiap perubahan `package.json`, `package-lock.json`, atau sumber di `resources/` harus disertai hasil build yang baru di commit yang sama (lihat bagian berikut).

## Pemeriksaan di CI

Workflow `.github/workflows/build-aset.yml` ("Cek Build Aset") berjalan pada pull request yang mengubah lockfile, sumber aset (`resources/js`, `resources/sass`, `resources/css`, `resources/vendor`), konfigurasi Vite, `replace.js`, atau `public/build*`. Langkahnya:

1. `npm ci --ignore-scripts` (versi paket persis dari `package-lock.json`)
2. `npm run build` dan `npm run build-web`
3. Gagal bila `public/build` atau `public/build-web` berbeda dari yang di-commit, termasuk berkas baru atau terhapus

Bila pemeriksaan gagal, bangun ulang dari dependensi yang bersih lalu commit hasilnya:

```bash
npm ci --ignore-scripts
npm run build
npm run build-web
git add public/build public/build-web
```

Pakai `npm ci`, bukan `npm install`. `npm install` dapat memakai `node_modules` lama atau memperbarui lockfile, sehingga hasil build berbeda dari CI. Perbedaan line ending (CRLF di Windows) tidak mengubah hasil build.

## Cache aset ber-hash

Berkas di `public/build/assets` dan `public/build-web/assets` diberi hash isi pada namanya, sehingga aman di-cache tanpa revalidasi. `public/.htaccess` mengirim `Cache-Control: public, max-age=31536000, immutable` untuk berkas tersebut bila server memakai Apache dengan `mod_headers`.

Bila aset dilayani lewat gateway atau web server lain (misal nginx dengan `expires 30d`), header ditentukan oleh konfigurasi server itu dan perlu disesuaikan oleh pengelola deploy, misalnya:

```nginx
location ~* ^/build(-web)?/assets/ {
    add_header Cache-Control "public, max-age=31536000, immutable";
    try_files $uri =404;
}
```
