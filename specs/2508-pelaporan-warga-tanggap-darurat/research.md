# Phase 0 Research: Laporan Bencana (Warga) — Tampilan & Notifikasi Kabupaten

Setiap entri menyelesaikan satu `NEEDS CLARIFICATION` dari Technical Context di `plan.md`, atau
mencatat keputusan desain yang tidak secara eksplisit ditulis di spec.md tapi diperlukan sebelum
Phase 1.

## R1 — Base URL & kredensial `LaporanBencanaApiService`

- **Decision**: Pakai konfigurasi database gabungan yang sudah ada — `config('app.databaseGabunganUrl')`
  (env `API_DATABASE_GABUNGAN_HOST`) sebagai base URL, dan `Setting::where('key',
  'database_gabungan_api_key')` sebagai token — **sama persis** dengan yang dipakai
  `DataSpasialApiService` hari ini. Path baru: prefix `/api/v1/laporan-bencana` (lihat
  `contracts/laporan-bencana-api.md`). Setelan operasional (timeout, cache) ditaruh di
  `config/laporanbencana.php` baru, pola sama `config/dataspasial.php`.
- **Rationale**: Dikonfirmasi langsung oleh pemilik produk (bukan lagi asumsi dari kemiripan
  konfigurasi): **"OpenSID/database gabungan" dan "API Satu Data" merujuk pada sistem yang
  sama** — repo [OpenSID/API-Database-Gabungan](https://github.com/OpenSID/API-Database-Gabungan)
  — bukan dua sistem berbeda yang kebetulan berbagi host. `LaporanBencanaApiService` memanggil
  API yang **sama persis** dengan yang dipanggil `DataSpasialApiService`, hanya menambah satu
  resource/path baru (`/api/v1/laporan-bencana`) di API yang sudah ada — bukan mengintegrasikan
  ke sistem kedua yang terpisah. Ini juga berarti hanya **satu** repo eksternal yang perlu
  dikoordinasikan untuk fitur ini (lihat R3), bukan dua.
- **Alternatives considered**: Setting/kredensial terpisah khusus laporan bencana — ditolak,
  tidak ada indikasi dari dokumen manapun (02, 04) bahwa database gabungan punya host/token
  berbeda untuk domain data yang berbeda; menambah Setting baru tanpa dasar hanya menambah
  permukaan konfigurasi tanpa manfaat.

## R2 — Pola value object hasil panggilan API

- **Decision**: Buat `LaporanBencanaResult` baru, API publik meniru persis `DataSpasialResult`
  (named constructor `data()`/`empty()`/`unavailable()`, `isData()`/`isEmpty()`/`isUnavailable()`,
  `userMessage()`, `logContext()`). `LaporanBencanaApiService` **tidak** extends `BaseApiService`
  — alasan yang sama persis dengan yang sudah didokumentasikan di
  `DataSpasialApiService`: `BaseApiService::apiCall()` mengembalikan array mentah dan
  melempar/flash `session('error_api')`, tidak kompatibel dengan FR-010 ("MUST NOT menampilkan
  halaman error/stack trace" — exception tidak boleh pernah lepas ke controller).
- **Rationale**: FR-010 meminta jaminan perilaku yang identik dengan yang sudah dipecahkan
  `DataSpasialResult`/`DataSpasialUnavailableException` untuk FR-014/FR-016 di slice DataSpasial;
  memakai ulang pola yang sudah terbukti dan teruji lebih aman daripada menurunkan jaminan yang
  sama dari nol.
- **Alternatives considered**: Menjadikan `DataSpasialResult` generik/dibagi dua domain — ditolak
  untuk slice ini: status/alasan kedua domain cukup berbeda maknanya, dan mengubah kelas yang
  sudah dipakai luas di fitur DataSpasial yang sudah rilis menambah risiko regresi untuk manfaat
  reuse yang marginal. Bisa ditinjau ulang kalau domain ketiga muncul dengan kebutuhan serupa.

## R3 — Ketersediaan endpoint sisi database gabungan untuk diuji

- **Decision**: Endpoint `GET /laporan-bencana` **belum dibangun** di repo
  [OpenSID/API-Database-Gabungan](https://github.com/OpenSID/API-Database-Gabungan) (lihat kontrak
  04 §6, baris OpenSID "Skema... + form capture ... belum digarap saat dokumen ini ditulis") — ini
  repo eksternal yang sama dengan yang sudah dikonfirmasi di R1 (bukan dua repo terpisah). OpenKab
  tetap melanjutkan desain & implementasi terhadap kontrak yang diusulkan di 04 §5.1 (payload
  contoh), dikunci sebagai kontrak kerja di `contracts/laporan-bencana-api.md`; **seluruh test**
  memakai `Http::fake()` (Constitution II), tidak menunggu endpoint nyata tersedia.
- **Rationale**: Dokumen 04 §0 sendiri menyatakan ia "bukan kontrak API final... disusun di tahap
  `/speckit.plan` masing-masing repo" — artinya OpenKab *diharapkan* mengusulkan/mengunci kontrak
  sisinya sendiri di tahap ini, bukan menunggu pasif. `spec.md` Assumptions juga eksplisit bahwa
  payload "dikonfirmasi ulang saat `/speckit.plan` begitu ... endpoint sisi database gabungan
  benar-benar tersedia untuk diuji" — kondisi itu belum terpenuhi hari ini, jadi dikunci sebagai
  risiko koordinasi lintas-repo (lihat bagian akhir dokumen ini), bukan blocker implementasi
  sisi OpenKab.
- **Risk carried forward (bukan NEEDS CLARIFICATION, tapi perlu dipantau)**: validasi end-to-end
  sungguhan (bukan lewat `Http::fake()`) baru bisa dilakukan setelah
  [OpenSID/API-Database-Gabungan](https://github.com/OpenSID/API-Database-Gabungan) merilis
  endpoint ini. Karena R1 sudah mengonfirmasi ini adalah repo/sistem yang sama dengan yang sudah
  melayani `DataSpasialApiService`, bar koordinasi lebih ringan dari yang diperkirakan sebelumnya
  — bukan dua repo terpisah yang perlu dihubungi, dan envelope respons kemungkinan besar mengikuti
  konvensi yang sudah ada (lihat `contracts/laporan-bencana-api.md`). Tetap direkomendasikan:
  bagikan `contracts/laporan-bencana-api.md` ke repo tersebut (mis. lewat issue/PR) sebagai
  proposal kontrak sebelum `/speckit.implement` dimulai, supaya penyesuaian (jika ada) tidak
  ditemukan setelah kode OpenKab selesai.

## R4 — Mekanisme scheduled job

- **Decision**: Artisan command baru `laporan-bencana:sync`, didaftarkan di `routes/console.php`
  lewat `Schedule::command('laporan-bencana:sync')->everyFiveMinutes()` — pola identik dengan
  `Schedule::command('otp:cleanup')->everyThirtyMinutes()` yang sudah ada. Interval 5 menit dipilih
  sebagai default paling konservatif dalam rentang 1–5 menit yang diusulkan kontrak 04 §5.1, pas
  dengan ambang SC-001 ("≤5 menit").
- **Rationale**: Tidak ada infrastruktur queue/worker baru yang dibutuhkan — Laravel Task
  Scheduling sudah dipakai di codebase ini untuk kebutuhan serupa (polling/cleanup berkala).
- **Alternatives considered**: Queue job + webhook — eksplisit ditolak kontrak 04 §5.1 untuk v1
  ("push/webhook... tidak diasumsikan dibutuhkan di v1"); tidak perlu dipertimbangkan ulang di
  sini.

## R5 — Skema tabel cursor polling

- **Decision**: Tabel `laporan_bencana_sync_states`, satu baris **per `kabupaten_id`** (bukan
  singleton global), kolom: `id`, `kabupaten_id` (unique), `last_checked_at` (nullable timestamp,
  null berarti belum pernah polling), `created_at`/`updated_at`.
- **Rationale**: Clarifications di spec.md mengunci bahwa satu instance OpenKab (deployment
  OpenDesa SiapPakai) bisa melayani >1 kabupaten/kota — cursor global akan salah menghitung
  "laporan baru sejak kapan" untuk kabupaten kedua dst. Desain per-`kabupaten_id` otomatis benar
  untuk kedua skenario deployment (Diskominfo: hanya akan ada satu baris; SiapPakai: satu baris
  per kabupaten yang dilayani).
- **Alternatives considered**: Cursor tunggal tanpa `kabupaten_id` — ditolak, salah untuk skenario
  multi-kabupaten yang baru dikonfirmasi di Clarifications.

## R6 — Tabel `notifications` belum ada di codebase

- **Decision**: Tambahkan migrasi standar Laravel untuk tabel `notifications` (struktur bawaan
  framework: `id` UUID, `type`, `notifiable_type`/`notifiable_id` polimorfik, `data` JSON, `read_at`,
  timestamps) — dikonfirmasi lewat pencarian di `database/migrations/` bahwa migrasi ini **belum
  pernah dibuat** di codebase OpenKab, karena belum ada fitur lain yang memakai Laravel
  Notifications channel `database`.
- **Rationale**: FR-005/FR-006/FR-007 butuh notifikasi in-app yang persisten (bertahan restart,
  bisa diklik ke halaman detail, tidak boleh duplikat) — Laravel Notifications channel `database`
  adalah mekanisme bawaan framework yang persis memenuhi ini, dan merupakan Key Entity yang sudah
  disepakati di spec.md (bukan keputusan baru di research ini, hanya implikasi teknisnya: tabel
  ini harus benar-benar dibuat lebih dulu).
- **Constitution check**: Tabel ini adalah state operasional OpenKab sendiri (siapa sudah
  diberitahu tentang laporan mana) — bukan salinan field domain laporan bencana itu sendiri (yang
  tetap 100% dibaca live) — sehingga diperbolehkan eksplisit oleh Constitution Principle III. Tetap
  dicatat di `plan.md` Complexity Tracking untuk transparansi karena ini genuinely tabel baru
  pertama kalinya di codebase ini, bukan karena melanggar prinsip.

## R7 — Pemetaan field ke DTO (identitas/dokumentasi/korban/kerusakan)

- **Decision**: Tidak ada keputusan baru yang perlu dibuat di sini — kelompok field sudah dikunci
  di kontrak 04 §2 dan §2a (tabel inti ramping + tabel anak `korban`/`kerusakan` *di sisi database
  gabungan*, bukan di OpenKab). Sisi OpenKab hanya perlu DTO/array value object yang mencerminkan
  struktur respons API (lihat `data-model.md`) — tidak ada migrasi/kolom OpenKab yang perlu
  didesain untuk ini karena OpenKab tidak memiliki tabel untuk data ini sama sekali (Constitution
  III).
- **Rationale**: Detail kolom (tipe, index) adalah tanggung jawab tim pemegang database gabungan
  per kontrak 04 §2a ("Catatan tanggung jawab") — bukan keputusan yang OpenKab perlu/boleh buat.
