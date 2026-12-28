<?php

namespace App\Http\Controllers;

use App\Models\KatalogData;
use Illuminate\Http\Request;

class KatalogDataController extends Controller
{
    /**
     * Katalog metadata dataset untuk Satu Data daerah (OpenSID/OpenKab#337).
     */
    public function index(Request $request)
    {
        $katalog = KatalogData::query()
            ->when($request->filled('q'), static function ($query) use ($request): void {
                $q = '%'.$request->query('q').'%';
                $query->where(static function ($query) use ($q): void {
                    $query->where('nama_dataset', 'like', $q)
                        ->orWhere('deskripsi', 'like', $q)
                        ->orWhere('produsen', 'like', $q)
                        ->orWhere('tags', 'like', $q);
                });
            })
            ->orderBy('nama_dataset')
            ->paginate(15)
            ->withQueryString();

        return view('katalog-data.index', [
            'katalog' => $katalog,
            'q' => $request->query('q', ''),
        ]);
    }
}
