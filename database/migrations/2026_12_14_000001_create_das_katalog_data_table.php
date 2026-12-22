<?php

use App\Enums\Modul;
use App\Models\Team;
use Database\Seeders\DasKatalogDataTableSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

/**
 * Katalog metadata dataset Satu Data (OpenSID/OpenKab#337): tabel
 * `das_katalog_data`, izin `katalog-data-*`, menu "Satu Data > Katalog
 * Metadata", dan isi awal dari DasKatalogDataTableSeeder.
 *
 * IDEMPOTEN: aman dijalankan berkali-kali (hasTable/hasColumn + findOrCreate).
 */
return new class extends Migration
{
    private const PARENT_PERMISSION = 'satu-data';

    private const PERMISSION = 'katalog-data';

    public function up(): void
    {
        if (! Schema::hasTable('das_katalog_data')) {
            Schema::create('das_katalog_data', static function (Blueprint $table): void {
                $table->id();
                $table->string('nama_dataset');
                $table->text('deskripsi')->nullable();
                $table->string('produsen')->nullable();
                $table->string('satuan')->nullable();
                $table->string('frekuensi')->nullable();
                $table->string('klasifikasi')->nullable()->comment('Klasifikasi data sesuai UU 28/2026 (Publik/Terbatas)');
                $table->unsignedSmallInteger('tahun_mulai')->nullable();
                $table->string('url_api')->nullable();
                $table->string('tags')->nullable();
                $table->timestamps();
            });
        }

        Permission::findOrCreate(self::PARENT_PERMISSION, 'web');

        foreach (Modul::permision as $ability) {
            Permission::findOrCreate(self::PERMISSION.'-'.$ability, 'web');
        }

        (new DasKatalogDataTableSeeder())->run();

        if (Team::where('name', 'administrator')->exists()) {
            Artisan::call('admin:menu-update');
        }
    }

    public function down(): void
    {
        // Lepaskan grup menu Satu Data dari seluruh tim sebelum izin dihapus.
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

        Schema::dropIfExists('das_katalog_data');

        foreach (Modul::permision as $ability) {
            Permission::where('name', self::PERMISSION.'-'.$ability)->delete();
        }

        Permission::where('name', self::PARENT_PERMISSION)->delete();
    }
};
