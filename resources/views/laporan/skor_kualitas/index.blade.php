@extends('layouts.index')

@section('title', $title)

@section('content_header')
    <h1>{{ $title }}</h1>
@stop

@section('content')
    @include('partials.breadcrumbs')

    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner"><h3>{{ $ringkasan['total_desa'] }}</h3><p>Total Desa</p></div>
                <div class="icon"><i class="fas fa-building"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3>{{ $ringkasan['baik'] }}</h3><p>Baik (skor &ge; 80)</p></div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3>{{ $ringkasan['cukup'] }}</h3><p>Cukup (50&ndash;79)</p></div>
                <div class="icon"><i class="fas fa-minus-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner"><h3>{{ $ringkasan['kurang'] }}</h3><p>Kurang (&lt; 50)</p></div>
                <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form method="get" class="form-inline float-right">
                <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach ($daftar_status as $s)
                        <option value="{{ $s }}" @selected($s === $status_terpilih)>{{ $s }}</option>
                    @endforeach
                </select>
                <a href="{{ route('kualitas-data.ekspor', ['status' => $status_terpilih]) }}" class="btn btn-sm btn-success">
                    <i class="fas fa-download"></i> Ekspor CSV
                </a>
            </form>
            <h3 class="card-title">Skor per Desa (sinkronisasi, aktivitas, kelengkapan isi)</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Kode Desa</th>
                            <th>Nama Desa</th>
                            <th>Kecamatan</th>
                            <th>Skor</th>
                            <th>Status</th>
                            <th>Sinkronisasi Terakhir</th>
                            <th>Login Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($baris as $item)
                            <tr>
                                <td>{{ $item['kode_desa'] }}</td>
                                <td>{{ $item['nama_desa'] }}</td>
                                <td>{{ $item['nama_kecamatan'] }}</td>
                                <td><strong>{{ $item['skor'] }}</strong></td>
                                <td>
                                    @if ($item['status'] === 'Baik')
                                        <span class="badge badge-success">{{ $item['status'] }}</span>
                                    @elseif ($item['status'] === 'Cukup')
                                        <span class="badge badge-warning">{{ $item['status'] }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $item['status'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $item['perubahan_terakhir'] }}</td>
                                <td>{{ $item['login_terakhir'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada data desa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop
