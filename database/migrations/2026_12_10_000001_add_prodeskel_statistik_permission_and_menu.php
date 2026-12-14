<?php

use App\Enums\Modul;
use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

/**
 * Menu "Prodeskel › Statistik Komoditas" + izin `prodeskel-statistik-*`
 * (OpenSID/OpenKab#882).
 *
 * Migrasi baru (pola `2026_10_22_070004_add_dataspasial_audit_permission_and_menu.php`)
 * agar riwayat migrasi yang sudah dijalankan tidak berubah.
 *
 * Yang dikerjakan:
 * 1. Membuat permission induk `prodeskel` dan `prodeskel-statistik-{read|write|edit|delete}`.
 * 2. Menyinkronkan menu + permission role `administrator` lewat `admin:menu-update`
 *    (menu berasal dari `App\Enums\Modul::Menu`).
 *
 * IDEMPOTEN: aman dijalankan berkali-kali (findOrCreate + menu-update).
 */
return new class extends Migration
{
    private const PARENT_PERMISSION = 'prodeskel';

    private const PERMISSION = 'prodeskel-statistik';

    public function up(): void
    {
        Permission::findOrCreate(self::PARENT_PERMISSION, 'web');

        foreach (Modul::permision as $ability) {
            Permission::findOrCreate(self::PERMISSION.'-'.$ability, 'web');
        }

        if (Team::where('name', 'administrator')->exists()) {
            Artisan::call('admin:menu-update');
        }
    }

    public function down(): void
    {
        // Lepaskan grup menu Prodeskel dari seluruh tim sebelum izin dihapus,
        // agar menu tidak menunjuk ke route tanpa izin setelah rollback.
        foreach (Team::all() as $team) {
            $menu = is_array($team->menu) ? $team->menu : [];
            $tersaring = array_values(array_filter(
                $menu,
                static fn ($group): bool => ($group['permission'] ?? null) !== self::PARENT_PERMISSION
            ));

            if (count($tersaring) !== count($menu)) {
                $team->update(['menu' => $tersaring]);
            }
        }

        foreach (Modul::permision as $ability) {
            Permission::where('name', self::PERMISSION.'-'.$ability)->delete();
        }

        Permission::where('name', self::PARENT_PERMISSION)->delete();
    }
};
