<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom value perlu muat daftar panjang (mis. daftar host image proxy).
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('value')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('settings')->whereRaw('CHAR_LENGTH(`value`) > 255')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: ada settings.value lebih dari 255 karakter. Kecilkan atau hapus nilai tersebut terlebih dahulu.');
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->string('value', 255)->change();
        });
    }
};
