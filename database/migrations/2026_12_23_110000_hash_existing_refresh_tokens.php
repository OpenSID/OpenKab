<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ubah refresh token yang masih plaintext menjadi hash SHA-256 di tempat.
     *
     * Klien tetap memegang nilai plaintext, dan hash(plaintext) sama dengan yang dicari
     * oleh kode baru, sehingga sesi yang sudah ada tidak perlu login ulang.
     *
     * Refresh token dibuat dengan Str::random(100), jadi panjang plaintext selalu 100,
     * sedangkan hash SHA-256 hex selalu 64. Filter panjang ini membuat migrasi aman
     * dijalankan ulang (baris yang sudah di-hash tidak di-hash dua kali).
     */
    public function up(): void
    {
        DB::table('refresh_tokens')
            ->whereRaw('CHAR_LENGTH(refresh_token) = 100')
            ->update([
                'refresh_token' => DB::raw('SHA2(refresh_token, 256)'),
            ]);
    }

    /**
     * Tidak dapat dibalik: hash satu arah dan plaintext asli tidak disimpan.
     */
    public function down(): void
    {
        //
    }
};
