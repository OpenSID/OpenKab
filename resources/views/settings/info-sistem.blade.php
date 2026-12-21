{{-- Versi aplikasi dan diagnosis cache (issue #1344). Hanya nilai non-rahasia yang ditampilkan. --}}
@php
    $formatTanggal = fn ($tanggal) => $tanggal ? $tanggal->format('d-m-Y H:i:s T') : null;
    $opcache = $diagnosaCache['opcache'];
@endphp

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-info collapsed-card" data-testid="card-versi-aplikasi">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-code-branch"></i>&nbsp; Versi Aplikasi:
                    <strong>{{ $buildInfo['version'] }}</strong>
                    @if ($buildInfo['commit_pendek'])
                        <code>{{ $buildInfo['commit_pendek'] }}</code>
                    @endif
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Tampilkan/sembunyikan">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0">
                    <tbody>
                        <tr>
                            <th class="w-50">Versi</th>
                            <td>{{ $buildInfo['version'] }}</td>
                        </tr>
                        <tr>
                            <th>Commit</th>
                            <td>
                                @if ($buildInfo['commit'])
                                    <code title="{{ $buildInfo['commit'] }}">{{ $buildInfo['commit_pendek'] }}</code>
                                @else
                                    <span class="text-muted">tidak diketahui</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Waktu build</th>
                            <td>
                                @if ($buildInfo['built_at'])
                                    {{ $formatTanggal($buildInfo['built_at']) }}
                                @else
                                    <span class="text-muted">tidak diketahui</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Sumber identitas</th>
                            <td>{{ \App\Services\BuildInfoService::LABEL_SUMBER[$buildInfo['source']] ?? 'Tidak diketahui' }}</td>
                        </tr>
                        @foreach (['admin' => 'Aset admin (build)', 'web' => 'Aset web (build-web)'] as $kunci => $label)
                            <tr>
                                <th>{{ $label }}</th>
                                <td>
                                    @if ($buildInfo['assets'][$kunci])
                                        <code>{{ $buildInfo['assets'][$kunci]['hash'] }}</code>
                                        <small class="text-muted">(manifest {{ $formatTanggal($buildInfo['assets'][$kunci]['updated_at']) }})</small>
                                    @else
                                        <span class="text-muted">manifest tidak ditemukan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <th>PHP / Laravel</th>
                            <td>{{ PHP_VERSION }} / {{ app()->version() }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @if ($buildInfo['source'] !== \App\Services\BuildInfoService::SUMBER_BUILD)
                <div class="card-footer text-muted small">
                    <i class="fas fa-info-circle"></i>
                    Waktu build tercatat setelah menjalankan <code>php artisan openkab:build-info</code> di server (sebaiknya setiap deploy).
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-info collapsed-card" data-testid="card-diagnosis-cache">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-stethoscope"></i>&nbsp; Diagnosis Cache</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Tampilkan/sembunyikan">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0">
                    <tbody>
                        <tr>
                            <th class="w-50">Store / driver cache</th>
                            <td>{{ $diagnosaCache['driver']['store'] }} / {{ $diagnosaCache['driver']['driver'] ?? '-' }}</td>
                        </tr>
                        @foreach (['config' => 'Config cache', 'route' => 'Route cache', 'event' => 'Event cache'] as $kunci => $label)
                            <tr>
                                <th>{{ $label }}</th>
                                <td>
                                    @if ($diagnosaCache['framework'][$kunci])
                                        <span class="badge badge-warning">Aktif</span>
                                    @else
                                        <span class="badge badge-secondary">Tidak aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <th>OPcache</th>
                            <td>
                                @if (! $opcache['tersedia'])
                                    <span class="badge badge-secondary">Tidak tersedia</span>
                                @elseif (! $opcache['aktif'])
                                    <span class="badge badge-secondary">Tidak aktif</span>
                                @else
                                    <span class="badge badge-success">Aktif</span>
                                    <small class="d-block text-muted">
                                        validate_timestamps: {{ $opcache['validate_timestamps'] ? 'ya' : 'tidak' }},
                                        revalidate_freq: {{ $opcache['revalidate_freq'] }} detik,
                                        {{ number_format($opcache['skrip'], 0, ',', '.') }} skrip,
                                        {{ number_format($opcache['hits'], 0, ',', '.') }} hit,
                                        {{ number_format($opcache['misses'], 0, ',', '.') }} miss,
                                        memori {{ number_format($opcache['memori_terpakai'] / 1048576, 1, ',', '.') }} MB
                                    </small>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Cache proxy API</th>
                            <td>
                                @if ($diagnosaCache['api_proxy']['aktif'])
                                    <span class="badge badge-success">Aktif</span>
                                    TTL {{ $diagnosaCache['api_proxy']['ttl'] }} detik
                                @else
                                    <span class="badge badge-secondary">Tidak aktif</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-muted small">
                <i class="fas fa-info-circle"></i>
                Bila config cache aktif, perubahan <code>.env</code> baru berlaku setelah <code>php artisan config:cache</code> dijalankan ulang.
                Bila <code>validate_timestamps</code> tidak aktif, kode PHP baru terbaca setelah PHP-FPM dimuat ulang.
            </div>
        </div>
    </div>
</div>
