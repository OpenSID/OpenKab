<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Menu "Laporan Bencana" + permission `laporan-bencana-read`/`-write` (FR-008/
 * FR-009) — entri menu sudah ditambahkan ke `App\Enums\Modul::Menu` (kode).
 *
 * Pola sama persis migrasi top-level menu sederhana lain (mis.
 * `2026_04_23_063209_update_menu_admin.php`): `admin:menu-update` membaca
 * `Modul::Menu`, membuat seluruh permission turunannya (`-read`/`-write`/
 * `-edit`/`-delete`) lewat `Permission::findOrCreate`, dan menyinkronkannya
 * ke role `administrator`.
 *
 * Siapa persisnya pemegang `laporan-bencana-read` di luar `administrator`
 * (mis. role BPBD/Pusdalops-PB per kabupaten) SENGAJA tidak di-hard-code di
 * sini — itu keputusan konfigurasi per kabupaten lewat halaman Grup/Role yang
 * sudah ada (lihat spec.md Assumptions), bukan keputusan migrasi ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('admin:menu-update');
    }

    public function down(): void
    {
        // Pola sama migrasi menu top-level lain: `admin:menu-update` bersifat
        // deklaratif dari `Modul::Menu` saat ini — rollback kode (hapus entri
        // dari Modul::Menu) lalu jalankan ulang `admin:menu-update` secara
        // manual bila menu administrator perlu disinkronkan kembali.
    }
};
