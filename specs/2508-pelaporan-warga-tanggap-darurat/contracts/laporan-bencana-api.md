# Contract: API Database Gabungan — Laporan Bencana

**Status**: Kontrak kerja yang DIUSULKAN oleh sisi OpenKab, berdasarkan payload contoh di
[04-kontrak-bersama-pelaporan-warga.md §5.1](../../../docs/info-bencana/04-kontrak-bersama-pelaporan-warga.md#51-notifikasi-internal--opendk--openkab).
**Belum diimplementasikan** di sisi database gabungan saat dokumen ini ditulis (lihat
`research.md` R3) — dibagikan ke tim OpenSID untuk konfirmasi sebelum `/speckit.implement`.
Bukan kontrak final sampai dikonfirmasi tim pemegang database gabungan.

Base URL & auth: sama dengan `DataSpasialApiService` yang sudah berjalan —
`config('app.databaseGabunganUrl')` + header `Authorization: Bearer <database_gabungan_api_key>`
(lihat research.md R1).

## 1. `GET /api/v1/laporan-bencana`

Dipakai oleh dua konsumen di sisi OpenKab: halaman daftar (FR-002/FR-003/FR-011) dan job polling
notifikasi (FR-005) — parameter `diperbarui_sejak` hanya dipakai oleh job polling.

**Query parameters**:

| Parameter | Wajib | Contoh | Catatan |
|---|---|---|---|
| `status` | Ya | `diverifikasi` | OpenKab MUST selalu mengirim `status=diverifikasi` — tidak pernah meminta `baru` (FR-002) |
| `kabupaten_id` | Ya | `3201` | Wajib di setiap panggilan (FR-013) — filter isolasi multi-kabupaten |
| `diperbarui_sejak` | Tidak | `2026-12-31T10:00:00Z` | Dipakai job polling (FR-005); diisi dari `laporan_bencana_sync_states.last_checked_at`. Tidak dikirim jika `null` (belum pernah polling) |
| `halaman` / `per_halaman` | Tidak | `1` / `50` | Paginasi untuk halaman daftar (FR-011) |

**Response 200 (envelope diasumsikan konsisten dengan API Satu Data yang sudah ada — lihat
catatan di bawah)**:

```json
{
  "data": [
    {
      "id": "lb_0001",
      "jenis_bencana_kode": "...",
      "waktu_kejadian": "2026-12-30T14:00:00Z",
      "lokasi": { "desa": "...", "kecamatan": "...", "kabupaten": "..." },
      "koordinat": { "lat": -6.2, "lng": 106.8 },
      "deskripsi": "...",
      "dokumentasi": [{ "type": "foto", "url": "..." }],
      "ringkasan_korban": { "meninggal": 0, "hilang": 0, "luka_berat": 0, "luka_ringan": 0, "mengungsi": 12, "terdampak": 48 },
      "korban": [{ "kategori": "mengungsi", "usia": "dewasa", "jenis_kelamin": "P", "kelompok_rentan": false }],
      "kerusakan": [{ "jenis_aset": "rumah", "kondisi": "RS" }],
      "status": "diverifikasi",
      "pelapor_id": "...",
      "diverifikasi_oleh": "...",
      "diverifikasi_pada": "2026-12-30T15:30:00Z"
    }
  ],
  "meta": { "pagination": { "halaman": 1, "per_halaman": 50, "total": 1 } }
}
```

**Catatan envelope**: struktur `{"data": [...], "meta": {"pagination": {...}}}` diasumsikan sama
dengan konvensi yang sudah dipakai API Satu Data (dibaca `DataSpasialApiService` lewat
`$response->json('data')`/`$response->json('meta')`) — **bukan** kepastian, karena ini adalah
API berbeda (database gabungan, bukan API Satu Data) yang kebetulan di-host di server yang sama
per R1. Jika tim OpenSID mengonfirmasi envelope berbeda, hanya lapisan parsing di
`LaporanBencanaApiService` yang perlu berubah — `LaporanBencanaResult` dan seluruh pemanggil tidak
tersentuh.

## 2. `GET /api/v1/laporan-bencana/{id}`

Dipakai halaman detail (FR-004). Response: satu objek dengan struktur sama seperti satu item di
atas, ditambah field lengkap `korban`/`kerusakan` (bukan ringkasan saja — halaman daftar hanya
butuh `ringkasan_korban`, halaman detail butuh breakdown penuh per kontrak 04 §2).

**Response 404**: laporan tidak ditemukan atau bukan milik `kabupaten_id` yang aktif → OpenKab
MUST memperlakukan ini sebagai "tidak ditemukan" biasa (404 halaman), **bukan** sebagai kondisi
`unavailable` (FR-010 khusus untuk timeout/API tidak terjangkau, bukan untuk ID yang memang tidak
ada/tidak berhak diakses).

## 3. Penanganan kegagalan (berlaku untuk kedua endpoint)

| Kondisi di sisi API | Perlakuan `LaporanBencanaApiService` |
|---|---|
| Timeout / connection error / HTTP 5xx | `LaporanBencanaResult::unavailable(...)` — FR-010: UI menampilkan "Data sementara tidak tersedia", job polling mencatat lewat `Log::error()` (FR-014), **tidak** memajukan `last_checked_at` (supaya laporan yang terlewat saat API down tetap terambil di percobaan berikutnya) |
| HTTP 200, `data: []` | `LaporanBencanaResult::empty(...)` — FR-002 Acceptance Scenario 4 ("belum ada laporan") |
| HTTP 200, ada data | `LaporanBencanaResult::data(...)` |
| HTTP 404 pada endpoint detail | Diperlakukan sebagai "laporan tidak ditemukan", bukan `unavailable` (lihat bagian 2) |

Pesan teknis (status HTTP, body mentah) MUST hanya masuk `logContext()`/log backend, tidak pernah
sampai ke view — pola sama `DataSpasialResult::logContext()` (FR-010, Constitution VI).
