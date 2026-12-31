{{--
    Halaman daftar Laporan Bencana (FR-002/FR-003/FR-011).

    Hanya laporan berstatus `diverifikasi` yang pernah sampai ke sini —
    difilter di level query API (LaporanBencanaApiService::daftar()), bukan
    di view ini.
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
    @elseif ($result->isEmpty())
        <div class="card border-0 shadow-sm" data-testid="laporan-bencana-empty">
            <div class="card-body text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="mb-1">Belum ada laporan</h5>
                <p class="text-muted mb-0">
                    Belum ada laporan bencana yang diverifikasi untuk ditampilkan saat ini.
                </p>
            </div>
        </div>
    @else
        <div class="card card-outline card-danger">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap" data-testid="laporan-bencana-tabel">
                    <thead>
                        <tr>
                            <th>Jenis Bencana</th>
                            <th>Lokasi</th>
                            <th>Waktu Kejadian</th>
                            <th>Ringkasan Korban</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result->data as $laporan)
                            <tr data-testid="laporan-bencana-baris">
                                <td>
                                    <a href="{{ route('laporan-bencana.show', $laporan['id']) }}">
                                        {{ $laporan['jenis_bencana_kode'] ?? '-' }}
                                    </a>
                                </td>
                                <td>
                                    {{ $laporan['lokasi']['desa'] ?? '-' }}, {{ $laporan['lokasi']['kecamatan'] ?? '-' }}
                                </td>
                                <td>{{ $laporan['waktu_kejadian'] ?? '-' }}</td>
                                <td>
                                    @php($ringkasan = $laporan['ringkasan_korban'] ?? [])
                                    Terdampak: {{ $ringkasan['terdampak'] ?? 0 }} ·
                                    Mengungsi: {{ $ringkasan['mengungsi'] ?? 0 }}
                                </td>
                                <td><span class="badge badge-success">{{ $laporan['status'] ?? '-' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @php($totalHalaman = (int) ceil((($result->pagination()['total'] ?? count($result->data))) / $perHalaman))
            @if ($totalHalaman > 1)
                <div class="card-footer d-flex justify-content-between" data-testid="laporan-bencana-paginasi">
                    <a class="btn btn-sm btn-outline-secondary {{ $halaman <= 1 ? 'disabled' : '' }}"
                        href="{{ request()->fullUrlWithQuery(['halaman' => max(1, $halaman - 1)]) }}">
                        &laquo; Sebelumnya
                    </a>
                    <span>Halaman {{ $halaman }} dari {{ $totalHalaman }}</span>
                    <a class="btn btn-sm btn-outline-secondary {{ $halaman >= $totalHalaman ? 'disabled' : '' }}"
                        href="{{ request()->fullUrlWithQuery(['halaman' => min($totalHalaman, $halaman + 1)]) }}">
                        Selanjutnya &raquo;
                    </a>
                </div>
            @endif
        </div>
    @endif
@stop
