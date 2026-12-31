# Panduan Pengembang OpenKab

Panduan ini untuk siapa pun yang baru mulai mengembangkan OpenKab secara lokal: instalasi dasar,
lalu alat tambahan (Speckit) yang dipakai untuk fitur baru. Untuk topik yang lebih spesifik,
lihat dokumen terpisah yang dirujuk di tiap bagian.

## Alur kontribusi: kapan wajib PR, dan kapan boleh merge begitu CI hijau

`rilis-dev` adalah branch pengembangan aktif (base default untuk PR di repo ini). **Tidak pernah**
`git push` langsung ke `rilis-dev` — baik untuk kode maupun dokumentasi/test. Semuanya lewat PR;
bedanya hanya pada syarat merge-nya:

**Perubahan kode** — "kode" berarti apa pun yang mengubah perilaku aplikasi: `app/`, `routes/`,
`config/`, `database/migrations/`, `resources/views/`, dst.

1. Pastikan ada **issue** GitHub yang menjelaskan pekerjaannya. Belum ada? Buat dulu
   (`gh issue create` atau lewat web) — jangan buka PR tanpa issue untuk perubahan kode.
2. Buat branch baru dari `rilis-dev` (jangan commit di `rilis-dev` itu sendiri), commit di sana,
   lalu `git push -u origin <nama-branch>`.
3. Buka PR dengan base `rilis-dev`, dan **referensikan issue-nya** di deskripsi PR (mis.
   `Refs #1358` atau `Closes #1358` bila PR itu menuntaskan issue tsb sepenuhnya).
4. Merge menunggu review manusia — tidak cukup hanya CI hijau.

Contoh konkret pola ini: issue [#1358](https://github.com/OpenSID/OpenKab/issues/1358) dan PR
[#1359](https://github.com/OpenSID/OpenKab/pull/1359) (slice Laporan Bencana).

**Perubahan murni dokumentasi** (mis. `docs/`, `README.md`, `AGENTS.md`, `catatan_rilis.md`) **atau
murni test** (berkas di bawah `tests/` saja, tanpa menyentuh `app/`/`routes/`/kode lain) — **tetap
wajib lewat PR**, tapi **boleh di-merge begitu CI (lihat `.github/workflows/`) hijau**, tanpa
menunggu review manusia lebih dulu. Tidak perlu issue untuk kategori ini.

Begitu sebuah PR menyentuh kode aplikasi — walau disertai perubahan dokumentasi atau test — seluruh
PR itu mengikuti aturan kode di atas (issue + review manusia); jalur "merge setelah CI hijau" ini
hanya berlaku untuk PR yang **benar-benar tidak menyentuh kode aplikasi sama sekali**.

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
