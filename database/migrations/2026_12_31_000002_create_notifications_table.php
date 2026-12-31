<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel standar Laravel Notifications (channel `database`).
 *
 * Belum pernah dibuat di codebase ini (research.md R6) — tidak ada fitur lain
 * yang memakai notifikasi in-app sebelum fitur Laporan Bencana (FR-005/FR-006/
 * FR-007). Struktur bawaan framework, bukan tabel custom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
