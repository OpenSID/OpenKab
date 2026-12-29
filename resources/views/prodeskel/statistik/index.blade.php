@extends('layouts.index')

@section('title', 'Statistik Prodeskel')

@section('content_header')
    <h1>Statistik Komoditas Prodeskel</h1>
@stop

@section('content')
    @include('partials.breadcrumbs')

    @if (! $statistik['tersedia'])
        <div class="alert alert-warning">
            <h5><i class="icon fas fa-exclamation-triangle"></i> Data belum tersedia</h5>
            {{ $statistik['pesan'] }}
        </div>
    @elseif (! $statistik['ada_data'])
        <div class="alert alert-info">
            <h5><i class="icon fas fa-info-circle"></i> Belum ada data</h5>
            {{ $statistik['pesan'] }}
        </div>
    @else
        @php
            $ringkasan = $statistik['ringkasan'];
            $angka = static fn ($nilai) => $nilai > 0 ? number_format((float) $nilai, 2, ',', '.') : '-';
        @endphp

        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ number_format($ringkasan['total_keluarga'], 0, ',', '.') }}</h3>
                        <p>Keluarga Terdata</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ number_format($ringkasan['total_komoditas'], 0, ',', '.') }}</h3>
                        <p>Jenis Komoditas</p>
                    </div>
                    <div class="icon"><i class="fas fa-seedling"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{ number_format($ringkasan['total_kategori'], 0, ',', '.') }}</h3>
                        <p>Kategori Produksi</p>
                    </div>
                    <div class="icon"><i class="fas fa-layer-group"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3>{{ $angka($ringkasan['total_luas_panen']) }}</h3>
                        <p>Total Luas Panen</p>
                    </div>
                    <div class="icon"><i class="fas fa-map-marked-alt"></i></div>
                </div>
            </div>
        </div>

        <div class="callout callout-info">
            <p class="mb-0">
                Statistik ini diagregasi dari data produksi Prodeskel (komoditas pertanian, perikanan, dan
                peternakan) pada database gabungan. Data menjadi rujukan potensi desa untuk kebutuhan program MBG.
            </p>
        </div>

        @foreach ($statistik['kategori'] as $kategori)
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-seedling"></i> {{ $kategori['nama'] }}
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-info">
                            {{ count($kategori['items']) }} komoditas
                        </span>
                        <span class="badge badge-success">
                            {{ number_format($kategori['jumlah_keluarga'], 0, ',', '.') }} keluarga
                        </span>
                    </div>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped table-hover text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Komoditas</th>
                                <th>Satuan</th>
                                <th class="text-right">Jumlah Keluarga</th>
                                <th class="text-right">Luas Panen</th>
                                <th class="text-right">Jumlah Pohon</th>
                                <th class="text-right">Nilai Produksi (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kategori['items'] as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $item['komoditas'] }}</td>
                                    <td>{{ $item['satuan'] ?: '-' }}</td>
                                    <td class="text-right">{{ number_format($item['jumlah_keluarga'], 0, ',', '.') }}</td>
                                    <td class="text-right">{{ $angka($item['luas_panen']) }}</td>
                                    <td class="text-right">{{ $angka($item['jumlah_pohon']) }}</td>
                                    <td class="text-right">{{ $angka($item['nilai_produksi']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="font-weight-bold">
                                <td colspan="3" class="text-right">Subtotal</td>
                                <td class="text-right">{{ number_format($kategori['jumlah_keluarga'], 0, ',', '.') }}</td>
                                <td class="text-right">{{ $angka($kategori['luas_panen']) }}</td>
                                <td class="text-right">{{ $angka($kategori['jumlah_pohon']) }}</td>
                                <td class="text-right">{{ $angka($kategori['nilai_produksi']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title">Rekapitulasi</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <th>Total keluarga terdata</th>
                            <td>{{ number_format($ringkasan['total_keluarga'], 0, ',', '.') }} keluarga</td>
                        </tr>
                        <tr>
                            <th>Total jenis komoditas</th>
                            <td>{{ number_format($ringkasan['total_komoditas'], 0, ',', '.') }} komoditas</td>
                        </tr>
                        <tr>
                            <th>Total luas panen</th>
                            <td>{{ $angka($ringkasan['total_luas_panen']) }}</td>
                        </tr>
                        <tr>
                            <th>Total jumlah pohon</th>
                            <td>{{ $angka($ringkasan['total_jumlah_pohon']) }}</td>
                        </tr>
                        <tr>
                            <th>Total nilai produksi</th>
                            <td>Rp {{ $angka($ringkasan['total_nilai_produksi']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
