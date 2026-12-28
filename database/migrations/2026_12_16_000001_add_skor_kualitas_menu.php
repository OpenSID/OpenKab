<?php

use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Tambah menu "Skor Kualitas Data" (OpenSID/OpenKab#337) ke struktur menu
 * tim lewat `admin:menu-update` (sumber menu: App\Enums\Modul).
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
        // Menu dibangun ulang dari App\Enums\Modul pada menu-update berikutnya.
    }
};
