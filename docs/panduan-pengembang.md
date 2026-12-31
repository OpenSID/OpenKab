# Panduan Pengembang OpenKab

Panduan ini untuk siapa pun yang baru mulai mengembangkan OpenKab secara lokal: instalasi dasar,
lalu alat tambahan (Speckit) yang dipakai untuk fitur baru. Untuk topik yang lebih spesifik,
lihat dokumen terpisah yang dirujuk di tiap bagian.

## Prasyarat

- PHP 8.4 dan Composer.
- Node.js (versi yang sama dengan yang dipakai tim, lihat `package.json`) dan npm.
- MySQL (lokal atau lewat layanan lain) — lihat `AGENTS.md` bagian "Database Safety" sebelum
  menjalankan migrasi apa pun terhadap database yang sudah berisi data.
- [`uv`](https://docs.astral.sh/uv/getting-started/installation/) — hanya diperlukan untuk
  memasang Speckit, lihat bagian terakhir panduan ini.
- Claude Code (untuk memakai perintah `/speckit-*`).

## Instalasi lokal

Jalankan dari root repo setelah clone:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env` — minimal `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` mengarah ke database MySQL
lokal Anda (lihat `DB_CONNECTION=mysql` dkk. di `.env.example`).

```bash
php artisan migrate
```

**Jangan** pakai `migrate:fresh`, `migrate:refresh`, atau `db:wipe` bila database Anda sudah
berisi data yang ingin dipertahankan — lihat aturan lengkap di `AGENTS.md` bagian
"Database Safety" dan `.specify/memory/constitution.md` Prinsip I.

Build aset frontend (Vite): **lihat panduan terpisah** [docs/build-frontend.md](build-frontend.md)
— termasuk alasan memakai `npm install --ignore-scripts` dan perbedaan `npm run build` vs
`npm run build-web`.

Setelah itu, jalankan test yang relevan (bukan seluruh suite sekaligus — lihat `AGENTS.md`):

```bash
vendor/bin/pest tests/Feature/<Path>
```

Dan lint sebelum commit:

```bash
composer lint
```

## Menjalankan fitur yang bergantung pada API Database Gabungan

Beberapa fitur (mis. DataSpasial, Laporan Bencana) **tidak menyimpan datanya sendiri** — seluruh
baca/tulis melewati API Database Gabungan eksternal:

- URL dasar: `config('app.databaseGabunganUrl')` / env `API_DATABASE_GABUNGAN_HOST`.
- Token: baris `Setting` dengan `key = database_gabungan_api_key` (diisi lewat halaman Pengaturan
  aplikasi, atau lewat `php artisan tinker` saat development).

**Test otomatis tidak butuh API itu benar-benar hidup** — semuanya memakai `Http::fake()` (lihat
`AGENTS.md` poin 5 "Database Safety"). Ini jalur verifikasi utama untuk fitur semacam ini; jangan
mengandalkan server eksternal yang hidup/mati untuk lulus-tidaknya test.

Untuk **melihat halaman fitur tsb di browser dengan data sungguhan**, Anda butuh instance API
Database Gabungan yang bisa dijangkau dan sudah mengimplementasikan endpoint yang relevan di sana.
Tanpa itu, halaman akan menampilkan status "Data sementara tidak tersedia" — ini **perilaku yang
benar** (data tak tersedia diperlakukan sebagai kondisi normal, bukan error), bukan bug pada
instalasi Anda. Catat host/token/instance yang Anda pakai (termasuk bila Anda menjalankan repo API
Database Gabungan itu sendiri secara lokal) di `dokumentasi-lokal/` — lihat bagian di bawah.

## Melihat aplikasi di browser (server lokal)

Setelah instalasi di atas, aplikasi perlu disajikan oleh sebuah web server lokal supaya bisa dibuka
di browser. Beberapa pilihan umum, pakai yang sudah biasa Anda gunakan:

- `php artisan serve` — paling sederhana, tidak perlu alat tambahan.
- [Laravel Herd](https://herd.laravel.com/) (macOS/Windows) — jalankan dari root repo:

  ```bash
  herd link <nama-site>
  ```

  lalu buka `http://<nama-site>.test`. Pastikan `APP_URL` di `.env` Anda mengikuti domain tsb
  (mis. `APP_URL=http://<nama-site>.test`), dan situs memakai PHP 8.4 (Herd memilih versi PHP per
  situs — cek di aplikasi Herd bila halaman error karena versi PHP).
- Laravel Valet, Docker, atau server lain yang sudah dipakai tim Anda.

`<nama-site>` murni pilihan lokal Anda (tidak perlu sama dengan nama repo) — catat nama/domain yang
Anda pakai di `dokumentasi-lokal/`.

## Nilai & variasi lokal (`dokumentasi-lokal/`)

Folder `dokumentasi-lokal/` ada di `.gitignore` — **tidak pernah ikut ter-commit**. Ini tempat yang
tepat untuk mencatat apa pun yang spesifik ke mesin/akun Anda sendiri dan tidak relevan untuk
anggota tim lain, misalnya:

- Kredensial/nama database lokal Anda (di luar nilai placeholder `.env.example`).
- Nama/domain server lokal yang Anda pakai (mis. domain Herd di atas).
- Host/token API Database Gabungan yang Anda pakai untuk development (termasuk bila Anda
  menjalankan instance-nya sendiri secara lokal).
- Nilai uji coba spesifik (mis. `kode_kabupaten` yang Anda pakai untuk menguji fitur tertentu).

Konvensi penamaan: satu berkas per orang, mis. `dokumentasi-lokal/setup-<nama-anda>.md`, supaya
tidak bentrok dengan catatan anggota tim lain. **Jangan** taruh kredensial atau detail spesifik
mesin di `docs/` atau `AGENTS.md` — keduanya ikut ter-commit dan dibaca semua orang (termasuk
agent coding).

## Memasang Speckit (perintah `/speckit-*`)

Repo ini memakai [Spec Kit](https://github.com/github/spec-kit) untuk alur kerja spesifikasi
fitur: `/speckit-specify` → `/speckit-clarify` → `/speckit-plan` → `/speckit-tasks` →
`/speckit-implement` (lihat `AGENTS.md` bagian "Speckit" dan prinsip-prinsip non-negotiable di
`.specify/memory/constitution.md`).

### Kenapa perlu langkah tambahan setelah clone

Repo ini membagikan `.specify/` lewat git (templates, scripts, dan
`.specify/memory/constitution.md`). **Tapi** perintah `/speckit-*` itu sendiri tersimpan di
`.claude/skills/speckit-*/SKILL.md`, dan folder `.claude/` **sengaja tetap di-gitignore** — bukan
kelalaian, melainkan rekomendasi alat `specify` sendiri (folder agent bisa menyimpan
kredensial/token lokal, jadi ia tidak ikut dibagikan lewat git secara default). Akibatnya, setelah
clone repo ini, perintah `/speckit-*` **belum tersedia** sampai Anda menjalankan langkah di bawah
sekali di mesin Anda.

### Langkah

```bash
uvx --from git+https://github.com/github/spec-kit.git specify init --here --integration claude --force
```

- `--here` — pasang ke direktori saat ini (repo yang sudah di-clone), bukan membuat project baru.
- `--integration claude` — hasilkan skill untuk Claude Code di `.claude/skills/speckit-*`.
- `--force` — lewati konfirmasi "direktori tidak kosong" (repo ini memang sudah berisi banyak
  berkas lain).

**Aman dijalankan berkali-kali / di repo yang sudah berisi `.specify/` terisi** — sudah diuji
bahwa perintah ini **tidak** menimpa `.specify/memory/constitution.md` atau berkas `.specify/`
lain yang sudah disesuaikan; ia hanya menambahkan apa yang belum ada (termasuk
`.claude/skills/speckit-*` yang memang belum pernah ter-clone).

Setelah selesai, buka Claude Code di repo ini — perintah `/speckit-specify`, `/speckit-clarify`,
`/speckit-plan`, `/speckit-tasks`, `/speckit-implement`, `/speckit-analyze`, `/speckit-checklist`,
`/speckit-constitution`, dan `/speckit-converge` sudah bisa dipanggil.

### Menyamakan versi Speckit dengan tim

Perintah di atas mengambil versi **terbaru** dari `github/spec-kit` (branch utama), bukan versi
yang dipin. Untuk memastikan Anda memakai versi yang sama dengan yang sudah dipakai menghasilkan
berkas di repo ini, bandingkan:

```bash
cat .specify/integration.json   # field "version", mis. "1.5.2.dev0"
```

dengan hasil instalasi Anda (field yang sama setelah langkah di atas). Spec Kit masih berkembang
cepat (banyak versi `.devN`) — jika berbeda, hasil Speckit (format pertanyaan `/speckit-clarify`,
struktur `plan.md`, dll.) bisa sedikit berbeda dari yang dipakai anggota tim lain. Ini biasanya
tidak fatal, tapi laporkan di tim bila Anda menemukan perbedaan perilaku yang membingungkan.

### Apa yang tetap tidak dibagikan lewat git (dan kenapa itu benar)

- `.claude/` secara umum (di luar `skills/speckit-*`) tetap di `.gitignore` — bisa berisi
  pengaturan/kredensial lokal per orang.
- `.specify/feature.json` (lewat `.specify/.gitignore` bawaan Spec Kit) — pointer ke fitur yang
  sedang dikerjakan di clone Anda, murni per-mesin, bukan sesuatu yang perlu disamakan dengan
  anggota tim lain.

Yang **sudah** dibagikan lewat git: seluruh `specs/*/spec.md`/`plan.md`/dst., `docs/info-bencana/*`,
dan `.specify/memory/constitution.md`, `.specify/templates/`, `.specify/scripts/` — bagian-bagian
yang memang perlu sama untuk semua orang.
