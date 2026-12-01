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
        </div>
        <div class="analytics-hero__actions d-flex flex-wrap gap-2">
            @can('analytics.payments.export')
            <a href="{{ route('analytics.payments.export-csv', $exportQuery) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="{{ route('analytics.payments.export-xlsx', $exportQuery) }}" class="btn btn-light"><i class="bi bi-file-earmark-excel me-1"></i>XLSX</a>
            <a href="{{ route('analytics.payments.export-pdf', $exportQuery) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            @endcan
        </div>
        <div class="analytics-hero__decoration" aria-hidden="true"><i class="bi bi-bar-chart-line"></i></div>
    </section>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Preset periode">
                    <button type="button" class="btn btn-sm {{ $activePreset === '7d' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-days="7">7 Hari</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === '30d' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-days="30">30 Hari</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === 'month' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-preset="month">Bulan Ini</button>
                    <button type="button" class="btn btn-sm {{ $activePreset === '' ? 'btn-primary' : 'btn-light border' }} js-period-preset" data-preset="custom">Custom</button>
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
                <div class="col-12 col-xl-8 d-flex gap-2 justify-content-end flex-wrap">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                    <a href="{{ route('analytics.payments.index') }}" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                </div>
            </form>
            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('analytics.payments.filters.save') }}" class="d-flex gap-2 flex-grow-1">
                    @csrf
                    @foreach($filters as $k => $v) @if($v !== null && $v !== '') <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif @endforeach
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama filter..." maxlength="80" required style="max-width:220px">
                    <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-bookmark-plus me-1"></i>Simpan Filter</button>
                </form>
                @foreach($savedFilters ?? [] as $sf)
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('analytics.payments.index', $sf->filters ?? []) }}" class="btn btn-light border">{{ $sf->name }}</a>
                        <form method="POST" action="{{ route('analytics.payments.filters.delete', $sf->uuid) }}" onsubmit="return confirm('Hapus filter ini?')">@csrf @method('DELETE')<button class="btn btn-light border text-danger" type="submit" aria-label="Hapus"><i class="bi bi-x"></i></button></form>
                    </div>
                @endforeach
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

    <div class="row g-2 mb-4">
        @foreach ($statCards as $card)
        @php $cmp = $comparison[$card['key']] ?? null; $tone = $cmp['sentiment'] ?? ($cmp['direction'] ?? 'flat'); @endphp
        <div class="col-6 col-md-4">
            <a href="{{ $filterUrl($card['filter']) }}" class="text-decoration-none payment-stat-link">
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
                    <div class="payment-chart-wrap"><canvas id="paymentTrendChart"></canvas></div>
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
                    <div class="payment-donut-wrap mb-3"><canvas id="paymentStatusChart"></canvas></div>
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
                                <div class="small text-body-secondary">{{ number_format($method['transactions']) }} transaksi <span class=\"text-body-secondary mx-1\">•</span> {{ $method['success_rate'] }}% berhasil</div>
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
                        <div><h6 class="mb-0 fw-semibold">Perlu Tindakan</h6><small class="text-body-secondary">Pembayaran manual pending</small></div>
                    </div>
                    <span class="badge bg-light-warning text-warning">{{ number_format($analytics['action_queue']['pending_manual_count']) }}</span>
                </div>
                <div class="card-body p-0">
                    @forelse ($analytics['action_queue']['pending_manual'] as $item)
                    <div class="payment-action-item">
                        <div class="min-w-0">
                            <div class="fw-semibold small text-truncate">{{ $item['order'] }}</div>
                            <div class="small text-body-secondary text-truncate">{{ $item['method_label'] }} <span class=\"text-body-secondary mx-1\">•</span> {{ $item['time'] }}</div>
                            <div class="small fw-semibold">Rp {{ number_format($item['amount'], 0, ',', '.') }}</div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            @if ($item['order_url'])
                            <a href="{{ $item['order_url'] }}" class="btn btn-sm btn-light border" title="Buka pesanan"><i class="bi bi-box-arrow-up-right"></i></a>
                            @endif
                            @if ($item['proof_url'])
                            <a href="{{ $item['proof_url'] }}" class="btn btn-sm btn-light border" title="Lihat bukti"><i class="bi bi-image"></i></a>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="p-4 text-center text-body-secondary small"><i class="bi bi-check2-circle d-block fs-4 mb-2 text-success"></i>Tidak ada pembayaran manual pending.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="analytics-section-icon"><i class="bi bi-table"></i></span>
                <div>
                    <h6 class="mb-0 fw-semibold">Semua Transaksi</h6>
                    <small class="text-body-secondary">Server-side pagination untuk data besar; filter dan export tetap mengikuti filter aktif.</small>
                </div>
            </div>
            <span class="badge bg-light-primary text-primary" id="paymentTableTotal">{{ number_format($analytics['summary']['total']) }} transaksi</span>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="small text-body-secondary" id="paymentTableInfo">Memuat...</div>
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-body-secondary" for="paymentPerPage">Baris</label>
                    <select id="paymentPerPage" class="form-select form-select-sm" style="width:auto">
                        @foreach([10,15,25,50,100] as $pp)
                        <option value="{{ $pp }}" @selected($pp===15)>{{ $pp }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 payment-table">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Pesanan</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Verifikasi</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTransactionsBody">
                        <tr><td colspan="7" class="text-center py-4 text-body-secondary">Memuat transaksi...</td></tr>
                    </tbody>
                </table>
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

#main-content .payment-muted { color:var(--modern-muted,#6c757d); }
@media (max-width: 767.98px) {
    #main-content .payment-stat-card .card-body { padding:1rem; min-height:124px; }
    #main-content .payment-stat-icon { width:42px; height:42px; flex-basis:42px; }
    #main-content .payment-chart-wrap { height:260px; }
}
</style>
@endpush

@push('after-script')
<script src="{{ asset('dist/assets/extensions/chart.js/chart.umd.js') }}"></script>
<script>
(function () {
    const fmtRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');
    const fmtNum = (v) => Number(v || 0).toLocaleString('id-ID');
    const filterForm = document.getElementById('paymentFilterForm');
    const baseUrl = @json(route('analytics.payments.index'));
    const dataUrl = @json(route('analytics.payments.data'));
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
    const info = document.getElementById('paymentTableInfo');
    const pageInfo = document.getElementById('paymentTablePageInfo');
    const totalBadge = document.getElementById('paymentTableTotal');
    const perPageSel = document.getElementById('paymentPerPage');
    const prevBtn = document.getElementById('paymentPrevPage');
    const nextBtn = document.getElementById('paymentNextPage');
    let page = 1;
    const badgeClass = { paid: 'success', pending: 'warning', failed: 'danger' };
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));

    async function loadTable() {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-body-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Memuat transaksi...</td></tr>';
        const params = new URLSearchParams(currentFilters);
        params.set('page', page);
        params.set('per_page', perPageSel.value);
        try {
            const res = await fetch(dataUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json();
            const rows = json.data || [];
            const meta = json.meta || {};
            totalBadge.textContent = fmtNum(meta.total || 0) + ' transaksi';
            info.textContent = meta.total ? `Menampilkan ${fmtNum(meta.from)}–${fmtNum(meta.to)} dari ${fmtNum(meta.total)} transaksi` : 'Tidak ada transaksi';
            pageInfo.textContent = `Halaman ${meta.current_page || 1} dari ${meta.last_page || 1}`;
            prevBtn.disabled = (meta.current_page || 1) <= 1;
            nextBtn.disabled = (meta.current_page || 1) >= (meta.last_page || 1);
            if (!rows.length) {
                tbody.innerHTML = `<tr><td colspan="7"><div class="analytics-empty py-4"><i class="bi bi-inbox"></i><strong>Tidak ada transaksi.</strong><a href="${baseUrl}" class="btn btn-sm btn-outline-primary mt-1">Reset filter</a></div></td></tr>`;
                return;
            }
            tbody.innerHTML = rows.map((r) => {
                const statusHref = baseUrl + '?' + new URLSearchParams({ ...currentFilters, status: r.status }).toString();
                const ver = r.has_proof ? `<span class="badge bg-light-secondary text-body-secondary">${esc(r.verification_label)}</span>` : '<span class="text-body-secondary">-</span>';
                const actions = `<div class="d-inline-flex gap-1">${r.order_url ? `<a href="${esc(r.order_url)}" class="btn btn-sm btn-light border" title="Detail pesanan"><i class="bi bi-eye"></i></a>` : ''}${r.proof_url ? `<a href="${esc(r.proof_url)}" class="btn btn-sm btn-light border" title="Bukti pembayaran"><i class="bi bi-paperclip"></i></a>` : ''}</div>`;
                return `<tr>
                    <td class="text-nowrap small">${esc(r.time)}</td>
                    <td class="fw-semibold small">${esc(r.order)}</td>
                    <td class="small">${esc(r.method_label)}</td>
                    <td><a href="${statusHref}" class="badge bg-light-${badgeClass[r.status] || 'secondary'} text-${badgeClass[r.status] || 'secondary'} text-decoration-none">${esc(r.status_label)}</a></td>
                    <td class="small">${ver}</td>
                    <td class="text-end fw-semibold small payment-num">${fmtRp(r.amount)}</td>
                    <td class="text-end">${actions}</td>
                </tr>`;
            }).join('');
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger">Gagal memuat data transaksi.</td></tr>';
        }
    }
    perPageSel.addEventListener('change', () => { page = 1; loadTable(); });
    prevBtn.addEventListener('click', () => { if (page > 1) { page--; loadTable(); } });
    nextBtn.addEventListener('click', () => { page++; loadTable(); });
    loadTable();
})();
</script>
@endpush




