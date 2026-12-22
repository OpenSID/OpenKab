<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->where('key', 'image_proxy_allowed_hosts')->exists()) {
            return;
        }

        DB::table('settings')->insert([
            'key' => 'image_proxy_allowed_hosts',
            'name' => 'Daftar Host Image Proxy',
            'value' => '[]',
            'type' => 'image_proxy',
            'attribute' => null,
            'description' => 'Host sumber gambar yang boleh diambil lewat /image-proxy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'image_proxy_allowed_hosts')->delete();
    }
};
