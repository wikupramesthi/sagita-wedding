@extends('layouts.app')
@section('title', 'Analytics Pembayaran')

@section('breadcrumb')
<x-breadcrumb title="Analytics Pembayaran" page="Pengaturan Sistem" active="Laporan Pembayaran" route="{{ route('analytics.payments.index') }}" />
@endsection

@section('content')
@php
    $filters = $analytics['filters'];
    $summary = $analytics['summary'];
    $comparison = $analytics['comparison'];
    $exportQuery = request()->query();
    $statusBadge = ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger'];
    $statCards = [
        ['key' => 'total', 'label' => 'Total Transaksi', 'value' => number_format($summary['total']), 'icon' => 'bi-receipt', 'tone' => 'purple', 'hint' => 'Semua transaksi', 'filter' => []],
        ['key' => 'paid', 'label' => 'Lunas', 'value' => number_format($summary['paid']), 'icon' => 'bi-check-circle', 'tone' => 'green', 'hint' => 'Berhasil dibayar', 'filter' => ['status' => 'paid']],
        ['key' => 'pending', 'label' => 'Menunggu', 'value' => number_format($summary['pending']), 'icon' => 'bi-hourglass-split', 'tone' => 'blue', 'hint' => 'Perlu tindak lanjut', 'filter' => ['status' => 'pending']],
        ['key' => 'failed', 'label' => 'Gagal', 'value' => number_format($summary['failed']), 'icon' => 'bi-x-circle', 'tone' => 'red', 'hint' => 'Gagal/kedaluwarsa', 'filter' => ['status' => 'failed']],
        ['key' => 'amount', 'label' => 'Omzet Lunas', 'value' => 'Rp ' . number_format($summary['amount'], 0, ',', '.'), 'icon' => 'bi-cash-stack', 'tone' => 'cyan', 'hint' => 'Hanya status lunas', 'filter' => ['status' => 'paid']],
        ['key' => 'net_amount', 'label' => 'Refund / Netto', 'value' => 'Rp ' . number_format($summary['net_amount'] ?? 0, 0, ',', '.'), 'icon' => 'bi-arrow-left-right', 'tone' => 'turquoise', 'hint' => 'Refund Rp ' . number_format($summary['refund_amount'] ?? 0, 0, ',', '.'), 'filter' => []],
    ];
    $activePreset = '';
    $today = now()->toDateString();
    if ($filters['to'] === $today) {
        $diff = \Carbon\Carbon::parse($filters['from'])->diffInDays(\Carbon\Carbon::parse($filters['to'])) + 1;
        $activePreset = $diff === 7 ? '7d' : ($diff === 30 ? '30d' : '');
    }
    if ($filters['from'] === now()->startOfMonth()->toDateString() && $filters['to'] === now()->endOfMonth()->toDateString()) $activePreset = 'month';
    $filterUrl = fn(array $override) => route('analytics.payments.index', array_merge(request()->query(), $override));
@endphp
<section class="section" id="paymentAnalyticsPage">
    <section class="analytics-hero mb-4" aria-labelledby="payment-analytics-title">
        <div class="analytics-hero__copy">
            <p class="analytics-hero__eyebrow"><i class="bi bi-credit-card-2-front me-2" aria-hidden="true"></i>Analitik pembayaran</p>
            <h1 id="payment-analytics-title">Laporan Pembayaran</h1>
            <p class="analytics-hero__subtitle">Pantau performa transaksi, omzet lunas, dan tren pembayaran per metode.</p>
            <span class="analytics-hero__meta"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ $analytics['period_label'] }} <span class="mx-1 text-body-secondary" aria-hidden="true">•</span> vs {{ $analytics['previous_period_label'] }}</span>
            <span class="analytics-hero__meta ms-2"><i class="bi bi-clock-history" aria-hidden="true"></i>Diperbarui {{ ($generatedAt ?? now())->translatedFormat('d M Y H:i') }}</span>
        </div>
        <div class="analytics-hero__actions d-flex flex-wrap gap-2">
            @can('analytics.payments.export')
            <div class="d-flex align-items-center gap-2">
                <label class="form-label small mb-0">Format</label>
                <select class="form-select form-select-sm" id="exportFormat" aria-label="Pilih format ekspor">
                    <option value="xlsx" {{ request()->query('format') === 'xlsx' ? 'selected' : '' }}>XLSX</option>
                    <option value="csv" {{ request()->query('format') === 'csv' ? 'selected' : '' }}>CSV</option>
                    <option value="pdf" {{ request()->query('format') === 'pdf' ? 'selected' : '' }}>PDF</option>
                </select>
                <a href="{{ route('analytics.payments.export-csv', $exportQuery) }}" class="btn btn-light" data-export-link><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                <a href="{{ route('analytics.payments.export-xlsx', $exportQuery) }}" class="btn btn-light" data-export-link><i class="bi bi-file-earmark-excel me-1"></i>XLSX</a>
                <a href="{{ route('analytics.payments.export-pdf', $exportQuery) }}" class="btn btn-light" data-export-link><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            </div>
            <form method="POST" action="{{ route('analytics.payments.export-async') }}" class="d-inline" id="asyncExportForm">@csrf @foreach($filters as $k=>$v) @if($v!==null && $v!=='')<input type="hidden" name="{{$k}}" value="{{$v}}">@endif @endforeach <input type="hidden" name="sort" id="asyncExportSort" value="{{ request()->query('sort','time') }}"><input type="hidden" name="dir" id="asyncExportDir" value="{{ request()->query('dir','desc') }}"><input type="hidden" name="format" id="exportFormatVal" value="xlsx"><button class="btn btn-light" type="submit" id="asyncExportBtn"><i class="bi bi-cloud-download me-1"></i>Ekspor Async</button></form>
            <button type="button" class="btn btn-light" id="copyFilterLinkBtn"><i class="bi bi-link-45deg me-1"></i>Salin Link</button>
            @endcan
        </div>
        <div class="analytics-hero__decoration" aria-hidden="true"><i class="bi bi-bar-chart-line"></i></div>
    </section>

    <div class="card border-0 shadow-sm mb-4 payment-filter-sticky" id="filterCard">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Preset periode">
                    <button type="button" class="btn btn-sm {{ $activePreset === '0d' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-days="0">Hari Ini</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === '7d' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-days="7">7 Hari</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === '30d' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-days="30">30 Hari</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === 'month' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-preset="month">Bulan Ini</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === '' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-preset="custom">Custom</button>
                    <a href="{{ $filterUrl(['status'=>'pending','aging'=>'over_24h']) }}" class="btn btn-sm btn-outline-warning">Antrian >24j</a>
                    <a href="{{ $filterUrl(['status'=>'pending','aging'=>'over_48h']) }}" class="btn btn-sm btn-outline-danger">Antrian >48j</a>
                </div>
                <div class="small text-body-secondary"><i class="bi bi-info-circle me-1"></i>Delta dibanding periode sebelumnya</div>
            </div>
            <form method="GET" action="{{ route('analytics.payments.index') }}" class="row g-3 align-items-end" id="paymentFilterForm">
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="from" class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" id="from" name="from" class="form-control" value="{{ $filters['from'] }}">
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="to" class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" id="to" name="to" class="form-control" value="{{ $filters['to'] }}">
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="method" class="form-label small fw-semibold">Metode</label>
                    <select id="method" name="method" class="form-select">
                        <option value="all" @selected($filters['method'] === 'all')>Semua metode</option>
                        @foreach (['midtrans' => 'Midtrans', 'qris_manual' => 'QRIS Manual', 'transfer_manual' => 'Transfer Manual', 'lainnya' => 'Lainnya'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['method'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                        @foreach (['paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="verification" class="form-label small fw-semibold">Verifikasi</label>
                    <select id="verification" name="verification" class="form-select">
                        <option value="all" @selected($filters['verification'] === 'all')>Semua verifikasi</option>
                        <option value="pending_review" @selected($filters['verification'] === 'pending_review')>Pending Review</option>
                        <option value="accepted" @selected($filters['verification'] === 'accepted')>Diterima</option>
                        <option value="rejected" @selected($filters['verification'] === 'rejected')>Ditolak</option>
                        <option value="none" @selected($filters['verification'] === 'none')>Tanpa Verifikasi</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="aging" class="form-label small fw-semibold">Umur Pending</label>
                    <select id="aging" name="aging" class="form-select">
                        <option value="all" @selected(($filters['aging'] ?? 'all') === 'all')>Semua umur</option>
                        <option value="over_24h" @selected(($filters['aging'] ?? '') === 'over_24h')>>24 jam</option>
                        <option value="over_48h" @selected(($filters['aging'] ?? '') === 'over_48h')>>48 jam</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="q" class="form-label small fw-semibold">Cari</label>
                    <input type="search" id="q" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="No. pesanan / ID">
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="amount_min" class="form-label small fw-semibold">Nominal Min</label>
                    <input type="number" min="0" step="1" id="amount_min" name="amount_min" class="form-control" value="{{ $filters['amount_min'] }}" placeholder="0">
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="amount_max" class="form-label small fw-semibold">Nominal Max</label>
                    <input type="number" min="0" step="1" id="amount_max" name="amount_max" class="form-control" value="{{ $filters['amount_max'] }}" placeholder="5000000">
                </div>
                <div class="col-12 col-sm-6 col-xl-2"><label for="compare_from" class="form-label small fw-semibold">Bandingkan Dari</label><input type="date" id="compare_from" name="compare_from" class="form-control" value="{{ $filters['compare_from'] ?? '' }}"></div>
                <div class="col-12 col-sm-6 col-xl-2"><label for="compare_to" class="form-label small fw-semibold">Bandingkan Sampai</label><input type="date" id="compare_to" name="compare_to" class="form-control" value="{{ $filters['compare_to'] ?? '' }}"></div>
                <div class="col-12 col-xl-4 d-flex gap-2 justify-content-end flex-wrap">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                    <a href="{{ route('analytics.payments.index', ['clear'=>1]) }}" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                    <button type="button" class="btn btn-light border" id="clearAllFiltersBtn"><i class="bi bi-x-circle"></i> Hapus Semua Filter</button>
                </div>
            </form>
            @php
                $chipMethodLabels = ['midtrans' => 'Midtrans', 'qris_manual' => 'QRIS Manual', 'transfer_manual' => 'Transfer Manual', 'lainnya' => 'Lainnya'];
                $chipStatusLabels = ['paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal'];
                $chipVerificationLabels = ['pending_review' => 'Pending Review', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'none' => 'Tanpa Verifikasi'];
                $chipAgingLabels = ['over_24h' => '>24 jam', 'over_48h' => '>48 jam'];
                $chipLabels = ['method' => 'Metode', 'status' => 'Status', 'verification' => 'Verifikasi', 'aging' => 'Umur', 'q' => 'Cari', 'amount_min' => 'Min', 'amount_max' => 'Max', 'compare_from' => 'Bandingkan dari', 'compare_to' => 'Bandingkan sampai'];
                $chipValue = function ($key, $value) use ($chipMethodLabels, $chipStatusLabels, $chipVerificationLabels, $chipAgingLabels) {
                    return match ($key) {
                        'method' => $chipMethodLabels[$value] ?? $value,
                        'status' => $chipStatusLabels[$value] ?? $value,
                        'verification' => $chipVerificationLabels[$value] ?? $value,
                        'aging' => $chipAgingLabels[$value] ?? $value,
                        'amount_min', 'amount_max' => 'Rp '.number_format((float) $value, 0, ',', '.'),
                        'compare_from', 'compare_to' => \Carbon\Carbon::parse($value)->translatedFormat('d M Y'),
                        default => (string) $value,
                    };
                };
                $activeChips = collect($filters)->filter(fn ($v, $k) => ! in_array($k, ['from', 'to', 'from_label', 'to_label'], true) && $v !== null && $v !== '' && $v !== 'all')
                    ->map(fn ($v, $k) => ['key' => $k, 'label' => $chipLabels[$k] ?? $k, 'value' => $chipValue($k, $v)]);
            @endphp
            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top align-items-center" id="activeFilterChips">
                <span class="small text-body-secondary me-1"><i class="bi bi-funnel-fill me-1"></i>Filter aktif:</span>
                @forelse($activeChips as $chip)
                    @php $chipFilters = array_merge($filters, [$chip['key'] => null]); @endphp
                    <a href="{{ route('analytics.payments.index', $chipFilters) }}" class="payment-chip" role="button" tabindex="0" aria-label="Hapus filter {{ $chip['label'] }}" title="Hapus filter {{ $chip['label'] }}">
                        <span class="payment-chip__key">{{ $chip['label'] }}</span><span class="payment-chip__value">{{ $chip['value'] }}</span><i class="bi bi-x" aria-hidden="true"></i>
                    </a>
                @empty
                    <span class="small text-body-secondary">Tidak ada filter tambahan</span>
                @endforelse
                @if($activeChips->isNotEmpty())
                    <a href="{{ route('analytics.payments.index', ['clear' => 1]) }}" class="payment-chip payment-chip--reset">Reset semua <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></a>
                @endif
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('analytics.payments.filters.save') }}" class="d-flex gap-2">
                        @csrf
                        @foreach($filters as $k => $v) @if($v !== null && $v !== '') <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif @endforeach
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama filter..." maxlength="80" required style="max-width:180px">
                        <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-bookmark-plus"></i></button>
                    </form>
                    @foreach($savedFilters ?? [] as $sf)
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('analytics.payments.index', $sf->filters ?? []) }}" class="btn btn-light border">{{ $sf->name }}</a>
                            <form method="POST" action="{{ route('analytics.payments.filters.delete', $sf->uuid) }}" onsubmit="return confirm('Hapus filter ini?')">@csrf @method('DELETE')<button class="btn btn-light border text-danger" type="submit" aria-label="Hapus filter {{ $sf->name }}"><i class="bi bi-x"></i></button></form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if ($analytics['truncated'])
    <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill mt-1" aria-hidden="true"></i>
        <div>Data dibatasi {{ number_format(\App\Services\Analytics\PaymentAnalyticsService::MAX_ROWS) }} transaksi terakhir. Persempit rentang tanggal untuk laporan yang lebih lengkap.</div>
    </div>
    @endif
    @if(!empty($analytics['alerts']))
    <div class="alert alert-danger d-flex align-items-start gap-2 mb-4" role="alert"><i class="bi bi-exclamation-octagon-fill mt-1"></i><div><div class="fw-semibold">Anomali terdeteksi</div><ul class="mb-0 ps-3">@foreach($analytics['alerts'] as $a)<li>{{ $a }}</li>@endforeach</ul></div></div>
    @endif
    <div id="asyncExportStatus" class="alert alert-info d-none mb-4" role="status" aria-live="polite">
        <div class="d-flex align-items-center gap-2 mb-2"><div class="spinner-border spinner-border-sm" id="asyncExportSpinner" aria-hidden="true"></div><div class="fw-semibold">Status Ekspor</div><button type="button" class="btn btn-sm btn-light border ms-auto" id="refreshExportStatus">Refresh</button></div>
        <div class="small text-body-secondary mb-2">Ekspor diproses di background. Anda bisa mengunduh file saat status siap.</div>
        <div id="asyncExportHistory" class="d-grid gap-2"></div>
    </div>
    @can('analytics.payments.export')
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="fw-semibold mb-3"><i class="bi bi-bell me-1"></i>Alert & Laporan Terjadwal</div>
        @if($errors->any())
        <div class="alert alert-danger py-2 small"><strong>Gagal menyimpan:</strong> {{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('analytics.payments.settings.update') }}" class="row g-3" id="alertReportForm">@csrf
            <div class="col-lg-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="fw-semibold"><i class="bi bi-bell me-1"></i>Alert Anomali</div>
                        <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="payment_alert_enabled" value="1" id="pae" @checked($settings?->payment_alert_enabled)><label class="form-check-label small" for="pae">Aktif</label></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4"><label class="form-label small mb-1">Pending &ge;</label><input type="number" min="1" name="payment_alert_pending_threshold" class="form-control form-control-sm" value="{{ $settings?->payment_alert_pending_threshold ?? 5 }}"></div>
                        <div class="col-4"><label class="form-label small mb-1">Gagal &ge;</label><input type="number" min="1" name="payment_alert_failed_threshold" class="form-control form-control-sm" value="{{ $settings?->payment_alert_failed_threshold ?? 3 }}"></div>
                        <div class="col-4"><label class="form-label small mb-1">Success &lt; %</label><input type="number" min="0" max="100" name="payment_alert_success_rate_min" class="form-control form-control-sm" value="{{ $settings?->payment_alert_success_rate_min ?? 70 }}"></div>
                        <div class="col-12"><label class="form-label small mb-1">Email alert</label><input type="email" name="payment_alert_email" class="form-control form-control-sm" value="{{ $settings?->payment_alert_email }}" placeholder="admin@domain.com"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="fw-semibold"><i class="bi bi-envelope-paper me-1"></i>Laporan Terjadwal</div>
                        <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="payment_report_enabled" value="1" id="pre" @checked($settings?->payment_report_enabled)><label class="form-check-label small" for="pre">Aktif</label></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-4"><label class="form-label small mb-1">Frekuensi</label><select name="payment_report_frequency" class="form-select form-select-sm"><option value="daily" @selected(($settings?->payment_report_frequency ?? 'daily')==='daily')>Harian</option><option value="weekly" @selected(($settings?->payment_report_frequency ?? '')==='weekly')>Mingguan</option></select></div>
                        <div class="col-12 col-sm-8"><label class="form-label small mb-1">Email laporan</label><input type="email" name="payment_report_email" class="form-control form-control-sm" value="{{ $settings?->payment_report_email }}" placeholder="admin@domain.com"></div>
                        <div class="col-12"><div class="small text-body-secondary"><i class="bi bi-info-circle me-1"></i>Alert dicek tiap jam; laporan harian pukul 07:30, mingguan Senin 07:30.</div></div>
                    </div>
                </div>
            </div>
            <div class="col-12 d-flex justify-content-end"><button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-save me-1"></i>Simpan Pengaturan</button></div>
        </form>
    </div></div>
    @endcan

    <div class="row g-2 mb-4 position-relative" id="paymentStatGrid" data-total="{{ $summary['total'] }}" aria-busy="false">
        @if ($summary['total'] === 0)
        <div class="col-12"><div class="alert alert-light border small mb-0 d-flex align-items-center gap-2"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Belum ada transaksi pada filter ini — kartu menampilkan nilai 0. Coba ubah rentang tanggal atau metode.</span></div></div>
        @endif
        @foreach ($statCards as $card)
        @php $cmp = $comparison[$card['key']] ?? null; $tone = $cmp['sentiment'] ?? ($cmp['direction'] ?? 'flat'); @endphp
        <div class="col-6 col-md-4">
            <a href="{{ $filterUrl($card['filter']) }}" class="text-decoration-none payment-stat-link" title="Filter {{ $card['label'] }}" onclick="return confirm('Yakin filter menjadi {{ $card['label'] }}?');">
                <div class="card analytics-stat-card payment-stat-card h-100" data-tone="{{ $card['tone'] }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="analytics-stat-label mb-1">{{ $card['label'] }}</div>
                                <div class="analytics-stat-value payment-stat-value">{{ $card['value'] }}</div>
                            </div>
                            <span class="stats-icon {{ $card['tone'] }} payment-stat-icon"><i class="bi {{ $card['icon'] }}"></i></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="payment-stat-meta min-w-0">
                                <span class="payment-stat-dot" aria-hidden="true"></span>
                                <span class="text-truncate" title="{{ $card['hint'] }}">{{ $card['hint'] }}</span>
                            </div>
                            @if ($cmp)
                            <span class="payment-delta payment-delta--{{ $tone }}" title="Periode sebelumnya: {{ $analytics['previous_period_label'] }}">
                                <i class="bi {{ $cmp['direction'] === 'up' ? 'bi-arrow-up-right' : ($cmp['direction'] === 'down' ? 'bi-arrow-down-right' : 'bi-dash') }}"></i>{{ $cmp['label'] }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent py-3 d-flex align-items-center gap-3">
                    <span class="analytics-section-icon"><i class="bi bi-graph-up"></i></span>
                    <div>
                        <h6 class="mb-0 fw-semibold">Tren Pembayaran</h6>
                        <small class="text-body-secondary">Transaksi dan omzet lunas per hari</small>
                    </div>
                </div>
                <div class="card-body">
                    @if (count($analytics['trend']) > 0)
                    <div class="payment-chart-wrap"><canvas id="paymentTrendChart" role="img" aria-label="Grafik tren transaksi dan omzet pembayaran"></canvas><p class="visually-hidden">Grafik menampilkan tren transaksi dan omzet lunas per hari. Gunakan tabel ringkasan di bawah.</p></div>
                    <details class="mt-3"><summary class="small text-primary">Lihat ringkasan data tren</summary>
                        <div class="table-responsive mt-2"><table class="table table-sm small mb-0"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Lunas</th><th>Omzet</th></tr></thead><tbody>@foreach($analytics['trend'] as $t)<tr><td>{{ $t['label'] }}</td><td>{{ $t['transactions'] }}</td><td>{{ $t['paid'] }}</td><td>Rp {{ number_format($t['amount'],0,',','.') }}</td></tr>@endforeach</tbody></table></div>
                    </details>
                    @else
                    <div class="analytics-empty">
                        <i class="bi bi-bar-chart"></i>
                        <strong>Belum ada transaksi pada rentang tanggal ini.</strong>
                        <span class="small">Coba ubah filter tanggal atau metode pembayaran.</span>
                        <a href="{{ route('analytics.payments.index') }}" class="btn btn-sm btn-outline-primary mt-1">Reset filter</a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent py-3 d-flex align-items-center gap-3">
                    <span class="analytics-section-icon analytics-section-icon--warm"><i class="bi bi-pie-chart"></i></span>
                    <div>
                        <h6 class="mb-0 fw-semibold">Distribusi Status</h6>
                        <small class="text-body-secondary">Komposisi transaksi pada filter aktif</small>
                    </div>
                </div>
                <div class="card-body">
                    @if ($summary['total'] > 0)
                    <div class="payment-donut-wrap mb-3"><canvas id="paymentStatusChart" role="img" aria-label="Grafik distribusi status pembayaran"></canvas><p class="visually-hidden">Grafik donat menampilkan proporsi status lunas, menunggu, dan gagal. Lihat ringkasan di bawah.</p></div>
                        <details class="mb-3"><summary class="small text-primary">Ringkasan status</summary><ul class="small mb-0 mt-1 ps-3">@foreach($analytics['status_distribution'] as $d)<li>{{ $d['label'] }}: {{ $d['count'] }} ({{ $d['percent'] }}%)</li>@endforeach</ul></details>
                    <div class="d-grid gap-2">
                        @foreach ($analytics['status_distribution'] as $dist)
                        <a href="{{ $filterUrl(['status' => $dist['key']]) }}" class="payment-legend-row text-decoration-none">
                            <span class="d-flex align-items-center gap-2"><span class="payment-legend-dot" style="background:{{ $dist['color'] }}"></span><span class="fw-semibold">{{ $dist['label'] }}</span></span>
                            <span class="text-body-secondary">{{ number_format($dist['count']) }} <span class="payment-muted">({{ $dist['percent'] }}%)</span></span>
                        </a>
                        @endforeach
                    </div>
                    @else
                    <div class="analytics-empty"><i class="bi bi-pie-chart"></i><strong>Belum ada data status.</strong></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
            @if(!empty($analytics['refunds']))
    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-transparent py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-arrow-return-left me-2"></i>Refund / Rekonsiliasi</h6></div>
    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Order</th><th>Nominal</th><th>Status</th><th>Ref</th><th>Tanggal</th></tr></thead><tbody>
    @foreach($analytics['refunds'] as $r)<tr><td>@if($r['order_url'])<a href="{{$r['order_url']}}">{{$r['order']}}</a>@else{{$r['order']}}@endif</td><td>Rp {{ number_format($r['amount'],0,',','.') }}</td><td><span class="badge bg-light-secondary">{{$r['status']}}</span></td><td class="text-truncate" style="max-width:180px">{{ $r['reference'] ?: '-' }}</td><td>{{ $r['date'] }}</td></tr>@endforeach
    </tbody></table></div></div>
    @endif
<div class="col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent py-3 d-flex align-items-center gap-3">
                    <span class="analytics-section-icon"><i class="bi bi-credit-card"></i></span>
                    <div>
                        <h6 class="mb-0 fw-semibold">Performa Metode</h6>
                        <small class="text-body-secondary">Omzet, komposisi status, dan tingkat keberhasilan</small>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($analytics['methods'] as $method)
                    <a href="{{ $filterUrl(['method' => $method['key']]) }}" class="payment-method-row text-decoration-none">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate text-body" title="{{ $method['label'] }}">{{ $method['label'] }}</div>
                                <div class="small text-body-secondary">{{ number_format($method['transactions']) }} transaksi <span class="text-body-secondary mx-1">•</span> {{ $method['success_rate'] }}% berhasil</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-body">Rp {{ number_format($method['amount'], 0, ',', '.') }}</div>
                                <span class="badge {{ $method['active'] ? 'bg-light-success text-success' : 'bg-light-secondary text-body-secondary' }}">{{ $method['active'] ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                        </div>
                        <div class="payment-stack" role="img" aria-label="Komposisi status {{ $method['label'] }}">
                            <span class="bg-success" style="width:{{ $method['transactions'] ? ($method['paid']/$method['transactions']*100) : 0 }}%"></span>
                            <span class="bg-warning" style="width:{{ $method['transactions'] ? ($method['pending']/$method['transactions']*100) : 0 }}%"></span>
                            <span class="bg-danger" style="width:{{ $method['transactions'] ? ($method['failed']/$method['transactions']*100) : 0 }}%"></span>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small text-body-secondary mt-2">
                            <span><span class="payment-legend-dot bg-success"></span>Lunas {{ number_format($method['paid']) }}</span>
                            <span><span class="payment-legend-dot bg-warning"></span>Menunggu {{ number_format($method['pending']) }}</span>
                            <span><span class="payment-legend-dot bg-danger"></span>Gagal {{ number_format($method['failed']) }}</span>
                        </div>
                    </a>
                    @empty
                    <div class="analytics-empty"><i class="bi bi-credit-card"></i><strong>Belum ada data metode.</strong></div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3 d-flex align-items-center gap-3">
                    <span class="analytics-section-icon analytics-section-icon--warm"><i class="bi bi-lightbulb"></i></span>
                    <div><h6 class="mb-0 fw-semibold">Insight Otomatis</h6><small class="text-body-secondary">Ringkasan yang bisa langsung ditindaklanjuti</small></div>
                </div>
                <div class="card-body d-grid gap-2">
                    @forelse ($analytics['insights'] as $insight)
                    <div class="payment-insight payment-insight--{{ $insight['tone'] }}">
                        <div class="payment-insight__icon"><i class="bi {{ $insight['icon'] }}"></i></div>
                        <div class="min-w-0">
                            <div class="small text-body-secondary">{{ $insight['title'] }}</div>
                            <div class="fw-semibold text-truncate" title="{{ $insight['value'] }}">{{ $insight['value'] }}</div>
                            <div class="small text-body-secondary">{{ $insight['description'] }}</div>
                        </div>
                    </div>
                    @empty
                    <div class="text-body-secondary small">Belum ada insight untuk filter ini.</div>
                    @endforelse
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="analytics-section-icon"><i class="bi bi-bell"></i></span>
                        <div><h6 class="mb-0 fw-semibold">Perlu Tindakan</h6><small class="text-body-secondary">Pending manual: {{ $analytics["action_queue"]["pending_manual_count"] ?? 0 }} · >24j: {{ $analytics["action_queue"]["overdue_24"] ?? 0 }} · >48j: {{ $analytics["action_queue"]["overdue_48"] ?? 0 }}</small></div>
                    </div>
                    @can('analytics.payments.export')
                    <form method="POST" action="{{ route('analytics.payments.bulk-verify') }}" id="bulkVerifyForm" class="d-flex gap-2">@csrf<input type="hidden" name="action" id="bulkVerifyAction" value="accept"><button type="submit" class="btn btn-sm btn-success" data-bulk-action="accept">Terima</button><button type="submit" class="btn btn-sm btn-outline-danger" data-bulk-action="reject">Tolak</button></form>
                    @endcan
                </div>
                <div class="card-body p-0">
                    @forelse ($analytics['action_queue']['pending_manual'] as $item)
                    <div class="payment-action-item">
                        <div class="d-flex align-items-start gap-2 min-w-0">
                            @can('analytics.payments.export')<input type="checkbox" name="payment_uuids[]" value="{{ $item['uuid'] }}" data-amount="{{ (float)$item['amount'] }}" form="bulkVerifyForm" class="form-check-input mt-1">@endcan
                            <div class="min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $item['order'] }} @if(($item['age_hours'] ?? 0) >= 48)<span class="badge bg-danger-subtle text-danger">>48j</span>@elseif(($item['age_hours'] ?? 0) >= 24)<span class="badge bg-warning-subtle text-warning">>24j</span>@endif</div>
                                <div class="small text-body-secondary text-truncate">{{ $item['method_label'] }} <span class="text-body-secondary mx-1">•</span> {{ $item['time'] }} <span class="text-body-secondary mx-1">•</span> {{ $item['aging_bucket'] ?? '' }}</div>
                                @if(!empty($item['audit_at']))<div class="small text-body-secondary">Audit: {{ $item['audit_event'] }} oleh {{ $item['audit_by'] }} • {{ $item['audit_at'] }}</div>@endif
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-semibold small text-nowrap">Rp {{ number_format($item['amount'],0,',','.') }}</span>
                            @if($item['order_url'])<a href="{{ $item['order_url'] }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>@endif
                        </div>
                    </div>
                    @empty
                    <div class="p-3 text-body-secondary small">Tidak ada pembayaran manual pending.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><h6 class="mb-0 fw-semibold">Transaksi Pembayaran</h6><small class="text-body-secondary" id="paymentTableInfo"></small></div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light-primary" id="paymentTableTotal">0</span>
                    <label class="small text-body-secondary" for="paymentPerPage">Baris</label>
                    <select id="paymentPerPage" class="form-select form-select-sm" style="width:auto">
                        @foreach([10,15,25,50,100] as $pp)
                        <option value="{{ $pp }}" @selected($pp===15)>{{ $pp }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-light border" id="paymentRefresh" title="Muat ulang data" aria-label="Muat ulang data transaksi"><i class="bi bi-arrow-clockwise"></i></button>
                </div>
            </div>
            <div id="paymentTableError" class="alert alert-danger d-none mx-3 mt-3 mb-0 d-flex align-items-center justify-content-between gap-2" role="alert"><span id="paymentTableErrorMsg">Gagal memuat data transaksi.</span><button type="button" class="btn btn-sm btn-outline-danger" id="paymentTableRetry">Coba lagi</button>            </div>
            <div class="card bg-light mb-3">
                <div class="input-group">
                    <input type="text" id="globalSearch" class="form-control form-control-sm" placeholder="Cari di tabel (order, metode, status)...">
                    <button class="btn btn-sm btn-outline-secondary" type="button" id="globalSearchBtn">Cari</button>
                </div>
            </div>
            <div id="paymentTableLoading" class="px-3 pt-3 d-none"><div class="small text-body-secondary mb-1">Memuat transaksi...</div><div class="progress" style="height:4px"><div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div></div></div>
            <div class="table-responsive payment-table-wrap">
                <table class="table table-hover align-middle mb-0 payment-table" aria-describedby="paymentTableInfo">
                    <thead class="table-light">
                        <tr>
                            <th aria-sort="descending"><button type="button" class="payment-sort-btn" data-sort="time">Waktu <i class="bi bi-sort-down payment-sort-icon" aria-hidden="true"></i></button></th>
                            <th><button type="button" class="payment-sort-btn" data-sort="order">Pesanan <i class="bi bi-arrow-down-up payment-sort-icon" aria-hidden="true"></i></button></th>
                            <th>Metode</th><th>Status</th><th>Verifikasi</th><th>Umur</th>
                            <th class="text-end"><button type="button" class="payment-sort-btn justify-content-end" data-sort="amount">Nominal <i class="bi bi-arrow-down-up payment-sort-icon" aria-hidden="true"></i></button></th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTransactionsBody">
                        @for($i=0;$i<5;$i++)<tr class="placeholder-glow"><td colspan="8"><span class="placeholder col-12"></span></td></tr>@endfor
                    </tbody>
                </table>
                <div class="d-md-none p-3 d-grid gap-2" id="paymentTransactionsCards" aria-live="polite"></div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <div class="small text-body-secondary" id="paymentTablePageInfo"></div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Paginasi transaksi">
                    <button type="button" class="btn btn-light border" id="paymentPrevPage"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" class="btn btn-light border" id="paymentNextPage"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('after-style')

<style>
#main-content .payment-stat-link { display:block; color:inherit; }
#main-content .payment-stat-card { border-radius: 1rem; transition: transform .18s ease, box-shadow .18s ease; }
#main-content .payment-stat-link:hover .payment-stat-card { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(15,23,42,.12); }
#main-content .payment-stat-card .card-body { padding: 1.15rem 1.2rem; min-height: 136px; display:flex; flex-direction:column; justify-content:space-between; }
#main-content .payment-stat-icon { width:46px; height:46px; border-radius:.9rem; flex:0 0 46px; box-shadow: inset 0 1px 0 rgba(255,255,255,.45); }
#main-content .payment-stat-value { font-size: clamp(1.35rem,2vw,1.85rem); line-height:1.15; letter-spacing:-.02em; word-break:break-word; font-variant-numeric: tabular-nums; }
#main-content .payment-stat-meta { display:flex; align-items:center; gap:.45rem; font-size:.76rem; color:var(--modern-muted,#6c757d); font-weight:600; min-width:0; }
#main-content .payment-stat-dot { width:.45rem; height:.45rem; border-radius:50%; background:currentColor; opacity:.45; flex:0 0 .45rem; }
#main-content .payment-stat-card[data-tone=purple] .payment-stat-meta { color:#6f63d6; }
#main-content .payment-stat-card[data-tone=green] .payment-stat-meta { color:#2f9e68; }
#main-content .payment-stat-card[data-tone=blue] .payment-stat-meta { color:#3b82f6; }
#main-content .payment-stat-card[data-tone=red] .payment-stat-meta { color:#ef4444; }
#main-content .payment-stat-card[data-tone=cyan] .payment-stat-meta { color:#0891b2; }
#main-content .payment-stat-card[data-tone=turquoise] .payment-stat-meta { color:#0d9488; }
#main-content .payment-delta { display:inline-flex; align-items:center; gap:.2rem; padding:.2rem .45rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; font-variant-numeric:tabular-nums; }
#main-content .payment-delta--up { color:#198754; background:rgba(25,135,84,.12); }
#main-content .payment-delta--down { color:#dc3545; background:rgba(220,53,69,.12); }
#main-content .payment-delta--flat { color:#6c757d; background:rgba(108,117,125,.12); }
#main-content .payment-chart-wrap { position:relative; height:320px; }
#main-content .payment-donut-wrap { position:relative; height:220px; max-width:280px; margin:0 auto; }
#main-content .payment-legend-row { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.55rem .75rem; border:1px solid var(--modern-border, #e9ecef); border-radius:.75rem; color:var(--bs-body-color); }
#main-content .payment-legend-row:hover { background:var(--modern-surface-soft,#f8f9fa); }
#main-content .payment-legend-dot { width:.55rem; height:.55rem; border-radius:50%; display:inline-block; flex:0 0 .55rem; }
#main-content .payment-method-row { display:block; padding:.85rem 0; border-bottom:1px solid var(--modern-border,#e9ecef); }
#main-content .payment-method-row:last-child { padding-bottom:0; border-bottom:0; }
#main-content .payment-method-row:hover { background:linear-gradient(90deg, rgba(94,114,228,.04), transparent); margin:0 -.5rem; padding-left:.5rem; padding-right:.5rem; border-radius:.75rem; }
#main-content .payment-stack { display:flex; width:100%; height:.55rem; border-radius:999px; overflow:hidden; background:var(--modern-surface-soft,#edf2f7); }
#main-content .payment-stack span { display:block; height:100%; }
#main-content .payment-insight { display:flex; gap:.75rem; padding:.8rem; border:1px solid var(--modern-border,#e9ecef); border-radius:.85rem; background:var(--modern-surface-soft,#f8f9fa); }
#main-content .payment-insight__icon { width:2.25rem; height:2.25rem; border-radius:.7rem; display:grid; place-items:center; flex:0 0 2.25rem; font-size:1rem; }
#main-content .payment-insight--success .payment-insight__icon { color:#198754; background:rgba(25,135,84,.12); }
#main-content .payment-insight--warning .payment-insight__icon { color:#f59f00; background:rgba(245,159,0,.14); }
#main-content .payment-insight--danger .payment-insight__icon { color:#dc3545; background:rgba(220,53,69,.12); }
#main-content .payment-insight--primary .payment-insight__icon { color:#5e72e4; background:rgba(94,114,228,.14); }
#main-content .payment-action-item { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.85rem 1.25rem; border-bottom:1px solid var(--modern-border,#e9ecef); }
#main-content .payment-action-item:last-child { border-bottom:0; }
#main-content .payment-num, #main-content .payment-table td, #main-content .payment-table th { font-variant-numeric: tabular-nums; }
#main-content .payment-sort-btn { display:inline-flex; align-items:center; gap:.3rem; width:100%; background:none; border:0; padding:0; font:inherit; font-weight:600; color:inherit; cursor:pointer; }
#main-content .payment-sort-btn:hover { color:var(--bs-primary,#5e72e4); }
#main-content .payment-sort-btn.is-active { color:var(--bs-primary,#5e72e4); }
#main-content .payment-sort-icon { font-size:.8em; opacity:.45; transition:opacity .15s ease; }
#main-content .payment-sort-btn.is-active .payment-sort-icon { opacity:1; }
#main-content .payment-chip { display:inline-flex; align-items:center; gap:.35rem; padding:.25rem .6rem; border-radius:999px; background:rgba(94,114,228,.1); border:1px solid rgba(94,114,228,.35); color:#3b4a9c; font-size:.78rem; font-weight:600; text-decoration:none; transition:background .15s ease, border-color .15s ease; }
#main-content .payment-chip:hover { background:rgba(94,114,228,.18); border-color:rgba(94,114,228,.55); color:#2f3d86; }
#main-content .payment-chip__key { opacity:.75; font-weight:600; }
#main-content .payment-chip__value { font-weight:700; }
#main-content .payment-chip .bi-x { font-size:.85em; opacity:.7; }
#main-content .payment-chip--reset { background:rgba(220,53,69,.08); border-color:rgba(220,53,69,.3); color:#b02a37; }
#main-content .payment-chip--reset:hover { background:rgba(220,53,69,.16); border-color:rgba(220,53,69,.5); color:#8f212b; }
#paymentStatGrid.is-loading { pointer-events:none; }
#paymentStatGrid.is-loading .payment-stat-card { opacity:.4; }
#paymentStatGrid.is-loading::after { content:''; position:absolute; inset:0; border-radius:.9rem; background:linear-gradient(90deg, rgba(255,255,255,.1), rgba(255,255,255,.65), rgba(255,255,255,.1)); background-size:200% 100%; animation:paymentStatSkeleton 1.1s ease-in-out infinite; z-index:2; }
@keyframes paymentStatSkeleton { 0% { background-position:200% 0; } 100% { background-position:-200% 0; } }

#main-content .payment-muted { color:var(--modern-muted,#6c757d); }
#main-content .payment-filter-sticky { position: sticky; top: .75rem; z-index: 20; }
#main-content .payment-delta--up { color:#146c43; background:#d1e7dd; }
#main-content .payment-delta--down { color:#b02a37; background:#f8d7da; }
#main-content .payment-delta--flat { color:#495057; background:#e9ecef; }
#main-content .payment-delta { border-radius:999px; padding:.2rem .55rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
#main-content .btn:focus-visible, #main-content .form-control:focus-visible, #main-content .form-select:focus-visible, #main-content a:focus-visible { outline:3px solid rgba(94,114,228,.35); outline-offset:2px; }
@media (max-width: 767.98px) {
    #main-content .payment-stat-card .card-body { padding:1rem; min-height:124px; }
    #main-content .payment-stat-icon { width:42px; height:42px; flex-basis:42px; }
    #main-content .payment-chart-wrap { height:260px; }
    #main-content .payment-filter-sticky { position: static; }
    #main-content .payment-table-wrap { display:none; }
}
@media (min-width: 768px) { #main-content #paymentTransactionsCards { display:none !important; } }

</style>
@endpush

@push('after-script')
<script src="{{ asset('dist/assets/extensions/chart.js/chart.umd.js') }}"></script>
<script>
(function () {
    const fmtRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');
    const fmtNum = (v) => Number(v || 0).toLocaleString('id-ID');
    const filterForm = document.getElementById('paymentFilterForm');
    const baseUrl = @json(route('analytics.payments.index', [], false));
    const dataUrl = @json(route('analytics.payments.data', [], false));
    const currentFilters = @json($analytics['filters']);

    function submitWith(overrides) {
        const params = new URLSearchParams(new FormData(filterForm));
        Object.entries(overrides || {}).forEach(([k, v]) => {
            if (v === null || v === undefined || v === '' || v === 'all') params.delete(k); else params.set(k, v);
        });
        window.location.href = baseUrl + '?' + params.toString();
    }

    document.querySelectorAll('.js-period-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            const from = document.getElementById('from');
            const to = document.getElementById('to');
            const now = new Date();
            const end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            let start = new Date(end);
            if (btn.dataset.preset === 'month') start = new Date(end.getFullYear(), end.getMonth(), 1);
            else if (btn.dataset.days) start.setDate(start.getDate() - (parseInt(btn.dataset.days, 10) - 1));
            else { from.focus(); return; }
            const iso = (d) => d.toISOString().slice(0, 10);
            from.value = iso(start); to.value = iso(end);
            filterForm.submit();
        });
    });

    const trend = @json($analytics['trend']);
    const trendCanvas = document.getElementById('paymentTrendChart');
    if (trendCanvas && typeof Chart !== 'undefined' && trend.length) {
        new Chart(trendCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: trend.map((i) => i.label),
                datasets: [
                    { label: 'Transaksi', data: trend.map((i) => i.transactions), borderColor: '#5e72e4', backgroundColor: 'rgba(94,114,228,.12)', borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 5, tension: .35, fill: true, yAxisID: 'y' },
                    { label: 'Omzet Lunas', data: trend.map((i) => i.amount), borderColor: '#2f9e68', backgroundColor: 'rgba(47,158,104,.08)', borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 5, tension: .35, fill: false, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                onClick: (evt, elements) => { if (!elements.length) return; const day = trend[elements[0].index]; if (day?.date) submitWith({ from: day.date, to: day.date }); },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Transaksi' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: (v) => fmtRp(v) }, title: { display: true, text: 'Omzet' } }
                },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: (ctx) => ctx.dataset.yAxisID === 'y1' ? ctx.dataset.label + ': ' + fmtRp(ctx.parsed.y) : ctx.dataset.label + ': ' + fmtNum(ctx.parsed.y) } } }
            }
        });
        trendCanvas.style.cursor = 'pointer';
    }

    const statusData = @json($analytics['status_distribution']);
    const statusCanvas = document.getElementById('paymentStatusChart');
    if (statusCanvas && typeof Chart !== 'undefined' && statusData.length) {
        new Chart(statusCanvas.getContext('2d'), {
            type: 'doughnut',
            data: { labels: statusData.map((i) => i.label), datasets: [{ data: statusData.map((i) => i.count), backgroundColor: statusData.map((i) => i.color), borderWidth: 0, hoverOffset: 4 }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '68%',
                onClick: (evt, elements) => { if (!elements.length) return; const item = statusData[elements[0].index]; if (item?.key) submitWith({ status: item.key }); },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + fmtNum(ctx.parsed) } } }
            }
        });
        statusCanvas.style.cursor = 'pointer';
    }

    const tbody = document.getElementById('paymentTransactionsBody');
    const cards = document.getElementById('paymentTransactionsCards');
    const info = document.getElementById('paymentTableInfo');
    const pageInfo = document.getElementById('paymentTablePageInfo');
    const totalBadge = document.getElementById('paymentTableTotal');
    const perPageSel = document.getElementById('paymentPerPage');
    const prevBtn = document.getElementById('paymentPrevPage');
    const nextBtn = document.getElementById('paymentNextPage');
    let page = 1;
    const initialSort = new URLSearchParams(window.location.search);
    let sortKey = ['time', 'amount', 'order'].includes(initialSort.get('sort')) ? initialSort.get('sort') : 'time';
    let sortDir = initialSort.get('dir') === 'asc' ? 'asc' : 'desc';
    const badgeClass = { paid: 'success', pending: 'warning', failed: 'danger' };
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    const setLoading = (on) => { document.getElementById('paymentTableLoading')?.classList.toggle('d-none', !on); if(on){ tbody.innerHTML = Array.from({length:5},()=>'<tr class="placeholder-glow"><td colspan="8"><span class="placeholder col-12"></span></td></tr>').join(''); if(cards) cards.innerHTML=''; } };
    function updateSortButtons() {
        document.querySelectorAll('.payment-sort-btn').forEach((btn) => {
            const active = btn.dataset.sort === sortKey;
            btn.classList.toggle('is-active', active);
            const icon = btn.querySelector('.payment-sort-icon');
            if (icon) icon.className = 'bi payment-sort-icon ' + (active ? (sortDir === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up');
            const th = btn.closest('th');
            if (th) active ? th.setAttribute('aria-sort', sortDir === 'asc' ? 'ascending' : 'descending') : th.removeAttribute('aria-sort');
        });
    }
    function syncSortToLinks() {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortKey);
        url.searchParams.set('dir', sortDir);
        window.history.replaceState({}, '', url.toString());
        document.querySelectorAll('[data-export-link]').forEach((a) => {
            const link = new URL(a.href, window.location.origin);
            link.searchParams.set('sort', sortKey);
            link.searchParams.set('dir', sortDir);
            a.href = link.toString();
        });
        const sortInput = document.getElementById('asyncExportSort');
        const dirInput = document.getElementById('asyncExportDir');
        if (sortInput) sortInput.value = sortKey;
        if (dirInput) dirInput.value = sortDir;
    }
    function markPageLoading() {
        const grid = document.getElementById('paymentStatGrid');
        if (grid) { grid.classList.add('is-loading'); grid.setAttribute('aria-busy', 'true'); }
    }


    const errBox = document.getElementById('paymentTableError');
    const retry = document.getElementById('paymentTableRetry');
    async function loadTable() {
        setLoading(true);
        if (errBox) errBox.classList.add('d-none');
        const params = new URLSearchParams();
        Object.entries(currentFilters).forEach(([k, v]) => { if (v === null || v === undefined || v === '') return; params.set(k, v); });
        params.set('page', page);
        params.set('per_page', perPageSel.value);
        params.set('sort', sortKey);
        params.set('dir', sortDir);
        try {
            const res = await fetch(dataUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('bad');
            const json = await res.json();
            const rows = json.data || [];
            const meta = json.meta || {};
            totalBadge.textContent = fmtNum(meta.total || 0) + ' transaksi';
            info.textContent = meta.total ? `Menampilkan ${fmtNum(meta.from)}–${fmtNum(meta.to)} dari ${fmtNum(meta.total)} transaksi` : 'Tidak ada transaksi';
            pageInfo.textContent = `Halaman ${meta.current_page || 1} dari ${meta.last_page || 1}`;
            prevBtn.disabled = (meta.current_page || 1) <= 1;
            nextBtn.disabled = (meta.current_page || 1) >= (meta.last_page || 1);
            if (!rows.length) {
                tbody.innerHTML = `<tr><td colspan="8"><div class="analytics-empty py-4"><i class="bi bi-inbox"></i><strong>Tidak ada transaksi.</strong><span class="small text-body-secondary">Coba ubah filter atau rentang tanggal.</span><a href="${baseUrl}" class="btn btn-sm btn-outline-primary mt-1">Reset filter</a></div></td></tr>`;
                if (cards) cards.innerHTML = `<div class="analytics-empty py-3"><strong>Tidak ada transaksi.</strong></div>`;
                return;
            }
            tbody.innerHTML = rows.map((r) => {
                const statusHref = baseUrl + '?' + new URLSearchParams({ ...currentFilters, status: r.status }).toString();
                const audit = r.audit_at ? `<div class="small text-body-secondary">${esc(r.audit_event||'')} oleh ${esc(r.audit_by||'-')} • ${esc(r.audit_at)}</div>` : '';
                const ver = r.has_proof ? `<span class="badge bg-light-secondary text-body-secondary">${esc(r.verification_label)}</span>${audit}` : (audit || '<span class="text-body-secondary">-</span>');
                const actions = `<div class="d-inline-flex gap-1">${r.order_url ? `<a href="${esc(r.order_url)}" class="btn btn-sm btn-light border" title="Detail pesanan"><i class="bi bi-eye"></i></a>` : ''}${r.proof_url ? `<a href="${esc(r.proof_url)}" class="btn btn-sm btn-light border" title="Bukti pembayaran"><i class="bi bi-paperclip"></i></a>` : ''}</div>`;
                const age = r.status==='pending' ? `<span class="badge ${r.age_hours>=48?'bg-danger-subtle text-danger':r.age_hours>=24?'bg-warning-subtle text-warning':'bg-light-secondary text-body-secondary'}" title="${esc(r.aging_bucket||'-')}">${esc(r.aging_bucket||'-')}</span>` : '<span class="text-body-secondary">-</span>';
                return `<tr>
                    <td class="text-nowrap small">${esc(r.time)}</td><td class="fw-semibold small">${esc(r.order)}</td><td class="small">${esc(r.method_label)}</td>
                    <td><a href="${statusHref}" class="badge bg-light-${badgeClass[r.status] || 'secondary'} text-${badgeClass[r.status] || 'secondary'} text-decoration-none" title="${esc(r.status_label)}">${esc(r.status_label)}</a></td>
                    <td class="small">${ver}</td><td class="small">${age}</td><td class="text-end fw-semibold small payment-num">${fmtRp(r.amount)}</td><td class="text-end">${actions}</td>
                </tr>`;
            }).join('');
            if (cards) cards.innerHTML = rows.map((r)=>`<div class="border rounded p-3"><div class="d-flex justify-content-between gap-2"><div><div class="fw-semibold">${esc(r.order)}</div><div class="small text-body-secondary">${esc(r.time)}</div></div><span class="badge bg-light-${badgeClass[r.status]||'secondary'} text-${badgeClass[r.status]||'secondary'}">${esc(r.status_label)}</span></div><div class="small mt-2">${esc(r.method_label)} • ${fmtRp(r.amount)}</div><div class="small text-body-secondary">Verifikasi: ${esc(r.verification_label||'-')} ${r.status==='pending'?'• '+esc(r.aging_bucket||''):''}</div>${r.audit_at?`<div class="small text-body-secondary">Audit: ${esc(r.audit_event||'')} oleh ${esc(r.audit_by||'-')} • ${esc(r.audit_at)}</div>`:''}<div class="mt-2 d-flex gap-1">${r.order_url?`<a href="${esc(r.order_url)}" class="btn btn-sm btn-light border">Detail</a>`:''}${r.proof_url?`<a href="${esc(r.proof_url)}" class="btn btn-sm btn-light border">Bukti</a>`:''}</div></div>`).join('');
        } catch (e) {
            tbody.innerHTML = '';
            if (cards) cards.innerHTML = '';
            if (errBox) errBox.classList.remove('d-none');
            window.showAppToast?.('Gagal memuat data transaksi: ' + (e?.message || 'koneksi error'), { type: 'error' });
        } finally { setLoading(false); }
    }
    retry?.addEventListener('click', loadTable);
    document.getElementById('paymentRefresh')?.addEventListener('click', loadTable);
    document.querySelectorAll('.payment-sort-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.sort;
            if (sortKey === key) { sortDir = sortDir === 'asc' ? 'desc' : 'asc'; }
            else { sortKey = key; sortDir = key === 'order' ? 'asc' : 'desc'; }
            page = 1;
            updateSortButtons();
            syncSortToLinks();
            loadTable();
        });
    });
    perPageSel.addEventListener('change', () => { page = 1; loadTable(); });
    prevBtn.addEventListener('click', () => { if (page > 1) { page--; loadTable(); } });
    nextBtn.addEventListener('click', () => { page++; loadTable(); });
    updateSortButtons();
    syncSortToLinks();
    loadTable();

    filterForm?.addEventListener('submit', markPageLoading);
    document.querySelectorAll('.js-period-preset').forEach((btn) => btn.addEventListener('click', markPageLoading));
    document.querySelectorAll('.payment-stat-link').forEach((link) => link.addEventListener('click', markPageLoading));

    document.getElementById('copyFilterLinkBtn')?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(window.location.href); window.showAppToast?.('Link filter disalin.', { type: 'success' }); }
        catch { window.prompt('Salin link ini:', window.location.href); }
    });
    document.getElementById('clearAllFiltersBtn')?.addEventListener('click', () => { window.location.href = baseUrl + '?clear=1'; });
    const exportStatusBox = document.getElementById('asyncExportStatus');
    const exportHistory = document.getElementById('asyncExportHistory');
    const exportStatusUrl = @json(route('analytics.payments.export-status', [], false));
    async function loadExportStatus() {
        if (!exportStatusBox) return;
        try {
            const res = await fetch(exportStatusUrl, { headers: { 'Accept':'application/json','X-Requested-With':'XMLHttpRequest' } });
            if (!res.ok) throw new Error();
            const json = await res.json();
            const rows = json.data || [];
            if (!rows.length) { exportHistory.innerHTML = '<div class="small text-body-secondary">Belum ada riwayat ekspor.</div>'; return; }
            exportHistory.innerHTML = rows.map((r) => {
                const badge = r.status==='ready' ? 'success' : (r.status==='failed' ? 'danger' : 'warning');
                const label = r.status==='ready' ? 'Siap' : (r.status==='failed' ? 'Gagal' : 'Diproses');
                const action = r.download_url ? `<a href="${r.download_url}" class="btn btn-sm btn-outline-success">Unduh</a>` : (r.status==='failed' ? `<span class="small text-danger">${esc(r.error_message||'Gagal')}</span>` : '<span class="small text-body-secondary">Menunggu...</span>');
                return `<div class="d-flex justify-content-between align-items-center gap-2 border rounded p-2 bg-white"><div class="min-w-0"><div class="small fw-semibold text-truncate">${esc(r.file_name||'Ekspor pembayaran')}</div><div class="small text-body-secondary">${esc(r.period_label||'-')} • ${esc(r.created_at||'')}</div></div><div class="d-flex align-items-center gap-2"><span class="badge bg-light-${badge} text-${badge}">${label}</span>${action}</div></div>`;
            }).join('');
            const hasProcessing = rows.some(r => r.status === 'processing');
            document.getElementById('asyncExportSpinner')?.classList.toggle('d-none', !hasProcessing);
            if (hasProcessing) setTimeout(loadExportStatus, 5000);
        } catch { exportHistory.innerHTML = '<div class="small text-danger">Gagal memuat status ekspor.</div>'; }
    }
    document.getElementById('refreshExportStatus')?.addEventListener('click', loadExportStatus);
    document.getElementById('asyncExportForm')?.addEventListener('submit', () => {
        exportStatusBox?.classList.remove('d-none');
        const btn = document.getElementById('asyncExportBtn'); if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...'; }
        setTimeout(loadExportStatus, 1200);
    });
    loadExportStatus();
    filterForm?.addEventListener('submit', (e) => {
        const from = document.getElementById('from').value, to = document.getElementById('to').value;
        const cf = document.getElementById('compare_from').value, ct = document.getElementById('compare_to').value;
        if (from && to && from > to) { e.preventDefault(); window.showAppToast?.('Tanggal mulai tidak boleh melebihi tanggal akhir.', { type: 'error' }); return; }
        if ((cf && !ct) || (!cf && ct)) { e.preventDefault(); window.showAppToast?.('Isi kedua tanggal pembanding atau kosongkan keduanya.', { type: 'error' }); return; }
        if (cf && ct && cf > ct) { e.preventDefault(); window.showAppToast?.('Rentang pembanding tidak valid.', { type: 'error' }); return; }
    });
    const bulkForm = document.getElementById('bulkVerifyForm');
    bulkForm?.querySelectorAll('[data-bulk-action]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const action = btn.dataset.bulkAction;
            const checked = Array.from(bulkForm.querySelectorAll('input[name="payment_uuids[]"]:checked'));
            if (!checked.length) { window.showAppToast?.('Pilih minimal satu pembayaran.', { type: 'error' }); return; }
            const labels = { accept: 'menerima', reject: 'menolak' };
            const total = checked.reduce((sum, cb) => sum + Number(cb.dataset.amount || 0), 0);
            if (!confirm(`Yakin ${labels[action] || 'memproses'} ${checked.length} pembayaran (total Rp ${total.toLocaleString('id-ID')})?`)) return;
            document.getElementById('bulkVerifyAction').value = action;
            bulkForm.submit();
        });
    });
})();
</script>
@endpush




