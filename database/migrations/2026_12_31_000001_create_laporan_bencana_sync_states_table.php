<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cursor polling job `laporan-bencana:sync` (FR-005), satu baris per
 * `kabupaten_id` (R5) — bukan data laporan bencana itu sendiri, murni
 * housekeeping operasional OpenKab, diperbolehkan eksplisit oleh
 * Constitution Principle III. Lihat data-model.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_bencana_sync_states', function (Blueprint $table) {
            $table->id();
            $table->string('kabupaten_id')->unique();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bencana_sync_states');
    }
};
