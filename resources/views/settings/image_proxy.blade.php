@extends('layouts.index')

@include('partials.select2_multi_select')

@section('content_header')
    <h1>Pengaturan Image Proxy</h1>
@stop

@section('content')
    @include('partials.breadcrumbs')

    <div class="row">
        <div class="col-lg-12">
            @include('common.alerts')
            @include('common.errors')
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <p class="mb-0">Host sumber gambar yang boleh diambil lewat <code>/image-proxy</code>. Host di luar daftar ditolak. Subdomain dari host yang terdaftar ikut diizinkan.</p>
                </div>
                {!! Html::form('PUT', route('image-proxy.update'))->open() !!}

                <div class="card-body">
                    <div class="form-group">
                        {!! Html::label('Host yang diizinkan:', 'image_proxy_hosts') !!}
                        <select name="hosts[]" id="image_proxy_hosts" class="form-control" multiple>
                            @foreach ($hosts as $host)
                                <option value="{{ $host }}" selected>{{ $host }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Ketik host (contoh: desa.example.id) lalu tekan Enter. Hapus pilihan untuk mengeluarkan host.</small>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" formaction="{{ route('image-proxy.generate') }}" class="btn btn-info btn-sm">
                        <i class="fas fa-sync"></i> Generate dari data desa
                    </button>
                    {!! Html::button('<i class="fas fa-save"></i> Simpan')->type('submit')->class('btn btn-primary btn-sm') !!}
                </div>

                {!! Html::form()->close() !!}
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script nonce="{{ csp_nonce() }}">
        document.addEventListener("DOMContentLoaded", function(event) {
            $('#image_proxy_hosts').select2({
                tags: true,
                tokenSeparators: [',', ' '],
                width: '100%',
                placeholder: 'Ketik host lalu Enter',
            });
        });
    </script>
@endsection
