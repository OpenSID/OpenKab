<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImageProxyHostsRequest;
use App\Services\ApiProxyService;
use App\Services\ImageProxyAllowlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ImageProxySettingController extends Controller
{
    public function __construct(
        private readonly ImageProxyAllowlistService $allowlist,
        private readonly ApiProxyService $apiProxy,
    ) {}

    public function index(): View
    {
        return $this->render($this->allowlist->hosts());
    }

    public function update(ImageProxyHostsRequest $request): RedirectResponse
    {
        $this->allowlist->save($request->hosts());

        return redirect()
            ->route('image-proxy.index')
            ->with('success', 'Daftar host image proxy berhasil disimpan.');
    }

    /**
     * Gabungkan host dari data desa dengan pilihan saat ini. Belum disimpan sampai admin menekan Simpan.
     */
    public function generate(ImageProxyHostsRequest $request): View
    {
        $current = $request->hosts();

        $response = $this->apiProxy->get('desa-aktif', ['page[size]' => 10000, 'page[number]' => 1]);

        if ($response === null) {
            session()->flash('error', 'Data desa tidak dapat diambil dari API. Coba lagi nanti.');

            return $this->render($current);
        }

        $merged = $this->allowlist->mergeHosts($current, $this->allowlist->hostsFromDesa($response['data'] ?? []));

        session()->flash('info', 'Ditambahkan '.count(array_diff($merged, $current)).' host baru dari data desa. Tekan Simpan untuk menyimpan.');

        return $this->render($merged);
    }

    /**
     * @param  string[]  $hosts
     */
    private function render(array $hosts): View
    {
        return view('settings.image_proxy', ['hosts' => $hosts]);
    }
}
