<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi expires_at untuk token yang belum punya masa berlaku (default Sanctum: null).
     *
     * Sebelum perubahan ini, token dengan expires_at null dicabut oleh aturan created_at
     * (sanctum.expiration = 1440 menit). Setelah aturan itu dilepas, token tersebut tidak
     * akan pernah kedaluwarsa. Migrasi ini memberi mereka masa berlaku = created_at + token_lifetime,
     * sehingga token yang sudah lewat 24 jam langsung tidak berlaku, dan sisanya berakhir sesuai jadwal.
     */
    public function up(): void
    {
        $minutes = (int) config('sanctum.token_lifetime', 1440);

        DB::table('personal_access_tokens')
            ->whereNull('expires_at')
            ->update([
                'expires_at' => DB::raw('DATE_ADD(COALESCE(created_at, NOW()), INTERVAL '.$minutes.' MINUTE)'),
            ]);
    }

    /**
     * Tidak dapat dibalik: setelah backfill, tidak ada cara membedakan baris yang
     * sebelumnya null dari yang memang diisi. Dibiarkan kosong agar aman.
     */
    public function down(): void
    {
        //
    }
};
