<?php

namespace App\Http\Controllers;

use App\Services\ProdeskelStatistikService;

class StatistikProdeskelController extends Controller
{
    /**
     * Statistik komoditas Prodeskel (pertanian, perikanan, peternakan).
     */
    public function index(ProdeskelStatistikService $service)
    {
        return view('prodeskel.statistik.index', [
            'statistik' => $service->statistikProduksi(),
        ]);
    }
}
