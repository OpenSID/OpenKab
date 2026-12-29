<?php

use App\Services\ApiProxyService;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Isi awal daftar host image proxy dari data desa (website dan logo).
     * Hanya berjalan jika daftar masih kosong. Jika API tidak tersedia, daftar dibiarkan kosong
     * dan dapat diisi lewat menu Pengaturan > Image Proxy.
     */
    public function up(): void
    {
        $allowlist = app(ImageProxyAllowlistService::class);

        if ($allowlist->hosts() !== []) {
            return;
        }

        try {
            $response = app(ApiProxyService::class)->get('desa-aktif', ['page[size]' => 10000, 'page[number]' => 1], 10);
        } catch (Throwable $e) {
            Log::warning('Migrasi image proxy: gagal mengambil data desa, daftar host dibiarkan kosong.', ['error' => $e->getMessage()]);

            return;
        }

        if ($response === null) {
            Log::warning('Migrasi image proxy: data desa tidak tersedia, daftar host dibiarkan kosong.');

            return;
        }

        $hosts = $allowlist->hostsFromDesa($response['data'] ?? []);

        if ($hosts !== []) {
            $allowlist->save($hosts);
        }
    }

    /**
     * Rollback tidak menghapus host, agar perubahan admin tidak hilang.
     */
    public function down(): void
    {
        //
    }
};
