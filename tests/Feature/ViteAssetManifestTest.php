<?php

use App\Models\Setting;

// Issue #1340: aset non-Vite (openkab.css, main.js, admin.js, admin.css) dibundel Vite
// sehingga nama berkasnya ber-hash dan berubah setiap isinya berubah.

test('helper mengembalikan path ber-hash dari manifest build-web', function () {
    $path = vite_manifest_path('resources/js/costume/admin.js', 'build-web');

    expect($path)->toStartWith('build-web/assets/admin-')
        ->and($path)->toEndWith('.js');
});

test('helper mengembalikan string kosong untuk entri yang tidak ada', function () {
    expect(vite_manifest_path('resources/js/tidak-ada.js', 'build-web'))->toBe('');
});

test('halaman login memuat admin.css dan admin.js hasil build Vite', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee(asset(vite_manifest_path('resources/css/costume/admin.css', 'build-web')), false)
        ->assertSee(asset(vite_manifest_path('resources/js/costume/admin.js', 'build-web')), false);
});

test('halaman web memuat openkab.css dan main.js hasil build Vite', function () {
    // Beranda web hanya dirender bila website aktif; set eksplisit agar tidak bergantung pada data database.
    Setting::updateOrCreate(['key' => 'website_enable'], ['value' => 1]);
    Setting::updateOrCreate(['key' => 'home_page'], ['value' => 'default']);

    $manifest = json_decode(file_get_contents(public_path('build-web/manifest.json')), true);

    $this->get('/')
        ->assertSee(asset('build-web/'.$manifest['resources/css/web/openkab.css']['file']), false)
        ->assertSee(asset('build-web/'.$manifest['resources/js/web/main.js']['file']), false);
});
