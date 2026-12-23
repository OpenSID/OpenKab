<?php

use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Menambahkan item menu "Database" (Pengaturan → Database, fitur backup) ke menu tim administrator.
 *
 * Migrasi 2026_07_03_000001_add_backup_menu sudah tercatat "Ran" di server yang dibuat sebelum
 * item ini ada di App\Enums\Modul::Menu, sehingga tidak pernah menyinkronkan menu. Migrasi baru
 * diperlukan karena migrasi lama tidak akan dijalankan ulang.
 *
 * Yang dikerjakan: admin:menu-update (menu berasal dari App\Enums\Modul::Menu dan
 * menyinkronkan izin role administrator).
 *
 * IDEMPOTEN: aman dijalankan berkali-kali.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Team::where('name', 'administrator')->exists()) {
            Artisan::call('admin:menu-update');
        }
    }

    public function down(): void
    {
        // Tidak ada rollback: menu tetap mengikuti App\Enums\Modul::Menu.
    }
};
