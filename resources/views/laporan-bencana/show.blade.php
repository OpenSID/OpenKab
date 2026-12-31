{{--
    Halaman detail Laporan Bencana (FR-004).

    Kelompok field mengikuti kontrak 04 §2: identitas kejadian, dokumentasi,
    data korban, kerusakan tingkat desa, + metadata lifecycle. Kelompok yang
    kosong tampil "belum diisi" (Acceptance Scenario 3), bukan disembunyikan.
--}}
@extends('layouts.index')

@section('title', $title)

@section('content_header')
    <h1>{{ $title }}</h1>
@stop

@section('content')
    @include('partials.breadcrumbs')
    @include('partials.flash_message')

    @if ($result->isUnavailable())
        @include('laporan-bencana.unavailable')
    @else
        <div class="card card-outline card-danger">
            <div class="card-header"><h3 class="card-title">Identitas Kejadian</h3></div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-3">Jenis Bencana</dt>
                    <dd class="col-sm-9">{{ $laporan['jenis_bencana_kode'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Waktu Kejadian</dt>
                    <dd class="col-sm-9">{{ $laporan['waktu_kejadian'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Lokasi</dt>
                    <dd class="col-sm-9">
                        {{ $laporan['lokasi']['desa'] ?? '-' }}, {{ $laporan['lokasi']['kecamatan'] ?? '-' }},
                        {{ $laporan['lokasi']['kabupaten'] ?? '-' }}
                    </dd>

                    <dt class="col-sm-3">Deskripsi</dt>
                    <dd class="col-sm-9">{{ $laporan['deskripsi'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Kronologis</dt>
                    <dd class="col-sm-9">{{ $laporan['kronologis'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Penyebab</dt>
                    <dd class="col-sm-9">{{ $laporan['penyebab'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Status</dt>
                    <dd class="col-sm-9"><span class="badge badge-success">{{ $laporan['status'] ?? '-' }}</span></dd>

                    <dt class="col-sm-3">Diverifikasi Oleh</dt>
                    <dd class="col-sm-9">{{ $laporan['diverifikasi_oleh'] ?? 'belum diisi' }}</dd>

                    <dt class="col-sm-3">Diverifikasi Pada</dt>
                    <dd class="col-sm-9">{{ $laporan['diverifikasi_pada'] ?? 'belum diisi' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Dokumentasi</h3></div>
            <div class="card-body">
                @php($dokumentasi = $laporan['dokumentasi'] ?? [])
                @if (empty($dokumentasi))
                    <p class="text-muted mb-0">belum diisi</p>
                @else
                    <div class="row">
                        @foreach ($dokumentasi as $media)
                            <div class="col-md-3 col-sm-4 mb-3">
                                @if (($media['type'] ?? null) === 'video')
                                    <video controls class="w-100" onerror="this.replaceWith(Object.assign(document.createElement('div'), {className: 'text-muted', innerText: 'Media tidak dapat dimuat'}))">
                                        <source src="{{ $media['url'] ?? '' }}">
                                    </video>
                                @else
                                    <img src="{{ $media['url'] ?? '' }}" class="w-100" alt="Dokumentasi laporan bencana"
                                        onerror="this.replaceWith(Object.assign(document.createElement('div'), {className: 'text-muted', innerText: 'Media tidak dapat dimuat'}))">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Data Korban</h3></div>
            <div class="card-body">
                @php($korban = $laporan['korban'] ?? [])
                @if (empty($korban))
                    <p class="text-muted mb-0">belum diisi</p>
                @else
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Usia</th>
                                <th>Jenis Kelamin</th>
                                <th>Kelompok Rentan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($korban as $orang)
                                <tr>
                                    <td>{{ $orang['kategori'] ?? '-' }}</td>
                                    <td>{{ $orang['usia'] ?? '-' }}</td>
                                    <td>{{ $orang['jenis_kelamin'] ?? '-' }}</td>
                                    <td>{{ ($orang['kelompok_rentan'] ?? false) ? 'Ya' : 'Tidak' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title">Kerusakan Tingkat Desa</h3></div>
            <div class="card-body">
                @php($kerusakan = $laporan['kerusakan'] ?? [])
                @if (empty($kerusakan))
                    <p class="text-muted mb-0">belum diisi</p>
                @else
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jenis Aset</th>
                                <th>Kondisi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kerusakan as $aset)
                                <tr>
                                    <td>{{ $aset['jenis_aset'] ?? '-' }}</td>
                                    <td>{{ $aset['kondisi'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    @endif
@stop
