@extends('layouts.index')

@section('plugins.chart', true)

@section('title', 'Dasbor')


@section('content')
    @include('partials.breadcrumbs')
    <div class="row">
        <div class="card rounded-0 border-0 shadow-none col-12">
            <div class="card-body">
                @include('dasbor.filter')
                @include('dasbor.summary')
            </div>
        </div>
        {{-- @include('dasbor.statistik_penduduk') --}}
        <div class="card rounded-0 border-0 shadow-none col-12">
            <div class="card-body">
                <h5>Perlu Perhatian — Desa Skor Kualitas Kurang / Sinkronisasi Lama</h5>
                @if ($peringatan->isEmpty())
                    <p class="text-muted mb-0">Tidak ada desa yang perlu perhatian saat ini, atau data sinkronisasi belum tersedia.</p>
                @else
                    <ul class="list-unstyled mb-2">
                        @foreach ($peringatan as $item)
                            <li>
                                <strong>{{ $item['nama_desa'] }}</strong> ({{ $item['nama_kecamatan'] }})
                                — skor <strong>{{ $item['skor'] }}</strong> ({{ $item['status'] }})
                                @if ($item['sinkron_lama'])
                                    <span class="badge badge-warning">Sinkronisasi terakhir: {{ $item['perubahan_terakhir'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('kualitas-data.index') }}" class="btn btn-sm btn-outline-primary">Lihat Skor Kualitas Data</a>
            </div>
        </div>
        <div class="card rounded-0 border-0 shadow-none col-12">
            <div class="card-body">
                @include('dasbor.peta')
            </div>
        </div>
        <div class="card rounded-0 border-0 shadow-none col-12">
            <div class="card-body">
                @include('dasbor.tabel_penduduk')
            </div>
        </div>
    </div>

@endsection
@push('js')
    <script nonce="{{ csp_nonce() }}">
        document.addEventListener("DOMContentLoaded", function(event) {
            $('li#kabupaten').remove();
            $('li#kecamatan').remove();
            $('li#desa').remove();

            $('#bt_filter').click(function() {
                $('#summary_block').trigger('change');
                //$('#statistik_penduduk_block').trigger('change');
                $('#tabel_penduduk_block').trigger('change');
                $('#map').trigger('change');
            });

            var kabLoaded = false;
            var loadAttempts = 0;
            var loadInterval = setInterval(function() {
                loadAttempts++;
                kabLoaded = $('#filter_kabupaten option').filter(function() {
                    return this.value !== '';
                }).length > 0;
                if (kabLoaded || loadAttempts > 50) {
                    clearInterval(loadInterval);
                    if (kabLoaded && !$('#filter_kabupaten').val()) {
                        $('#bt_filter').trigger('click');
                    }
                }
            }, 100);
        })
    </script>
@endpush
@push('css')
    <style nonce="{{ csp_nonce() }}">
        #barChart {
            min-height: 300px;
            height: 300px;
            max-height: 300px;
            max-width: 100%;
            display: block;
            width: 379px;
        }
    </style>
@endpush
