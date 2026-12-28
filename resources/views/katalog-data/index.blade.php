@extends('layouts.index')

@section('title', 'Katalog Metadata')

@section('content_header')
    <h1>Katalog Metadata Dataset</h1>
@stop

@section('content')
    @include('partials.breadcrumbs')

    <div class="card">
        <div class="card-header">
            <form method="get" class="form-inline float-right">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm mr-2" placeholder="Cari dataset, produsen, kata kunci">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Cari</button>
            </form>
            <h3 class="card-title">Satu Data &rsaquo; Katalog Metadata</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Nama Dataset</th>
                            <th>Produsen / Walidata</th>
                            <th>Satuan</th>
                            <th>Frekuensi</th>
                            <th>Klasifikasi</th>
                            <th>Tahun Mulai</th>
                            <th>Keterangan</th>
                            <th>URL API</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($katalog as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->nama_dataset }}</strong>
                                    @if ($item->tags)
                                        <br><small class="text-muted">{{ $item->tags }}</small>
                                    @endif
                                </td>
                                <td>{{ $item->produsen ?? '-' }}</td>
                                <td>{{ $item->satuan ?? '-' }}</td>
                                <td>{{ $item->frekuensi ?? '-' }}</td>
                                <td>{{ $item->klasifikasi ?? '-' }}</td>
                                <td>{{ $item->tahun_mulai ?? '-' }}</td>
                                <td>{{ $item->deskripsi ?? '-' }}</td>
                                <td>{{ $item->url_api ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada metadata dataset.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($katalog->hasPages())
            <div class="card-footer">
                {{ $katalog->links() }}
            </div>
        @endif
    </div>
@stop
