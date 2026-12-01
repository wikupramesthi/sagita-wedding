@extends('layouts.app')
@section('title', 'Analytics Pembayaran')

@section('breadcrumb')
<x-breadcrumb title="Analytics Pembayaran" page="Pengaturan Sistem" active="Laporan Pembayaran" route="{{ route('analytics.payments.index') }}" />
@endsection

@section('content')
@php
    $filters = $analytics['filters'];
    $summary = $analytics['summary'];
    $exportQuery = request()->query();
@endphp
<section class="section">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('analytics.payments.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="from" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                    <input type="date" id="from" name="from" class="form-control form-control-sm" value="{{ $filters['from'] }}">
                </div>
                <div class="col-12 col-md-3">
                    <label for="to" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                    <input type="date" id="to" name="to" class="form-control form-control-sm" value="{{ $filters['to'] }}">
                </div>
                <div class="col-12 col-md-2">
                    <label for="method" class="form-label small fw-semibold mb-1">Metode</label>
                    <select id="method" name="method" class="form-select form-select-sm">
                        <option value="all" @selected($filters['method'] === 'all')>Semua</option>
                        @foreach (['midtrans' => 'Midtrans', 'qris_manual' => 'QRIS Manual', 'transfer_manual' => 'Transfer Manual', 'lainnya' => 'Lainnya'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['method'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="all" @selected($filters['status'] === 'all')>Semua</option>
                        @foreach (['paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('analytics.payments.index') }}" class="btn btn-sm btn-light border" aria-label="Atur ulang filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <hr class="my-4 border-primary">
    @if ($summary['truncated'])
    <div class="alert alert-warning small" role="alert">
        Data ditampilkan maksimal {{ number_format(\App\Services\Analytics\PaymentAnalyticsService::MAX_ROWS) }} transaksi terakhir. Persempit rentang tanggal untuk laporan yang lebih lengkap.
    </div>
    @endif

    <div class="row g-3 mb-4 bg-light">
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Total Transaksi</div>
                    <div class="h4 mb-0 fw-bold">{{ number_format($summary['total']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Lunas</div>
                    <div class="h4 mb-0 fw-bold text-success">{{ number_format($summary['paid']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Menunggu</div>
                    <div class="h4 mb-0 fw-bold text-warning">{{ number_format($summary['pending']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Gagal</div>
                    <div class="h4 mb-0 fw-bold text-danger">{{ number_format($summary['failed']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Omzet Lunas</div>
                    <div class="h5 mb-0 fw-bold">Rp {{ number_format($summary['amount'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border rounded shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-body-secondary small">Tingkat Berhasil</div>
                    <div class="h4 mb-0 fw-bold">{{ $summary['success_rate'] }}%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-bar-chart-line me-2"></i> Tren Pembayaran</h6>
                        <small class="text-body-secondary">{{ $analytics['period_label'] }}</small>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Ekspor laporan">
                        @can('analytics.payments.export')
                        <a href="{{ route('analytics.payments.export-csv', $exportQuery) }}" class="btn btn-light border"><i class="bi bi-file-earmark-excel me-1"></i> CSV</a>
                        <a href="{{ route('analytics.payments.export-pdf', $exportQuery) }}" class="btn btn-light border"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    @if (count($analytics['trend']) > 0)
                    <canvas id="paymentTrendChart" height="110"></canvas>
                    @else
                    <div class="text-center text-body-secondary py-5">Belum ada transaksi pada rentang tanggal ini.</div>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul me-2"></i> Transaksi Terakhir</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Pesanan</th>
                                <th>Metode</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($analytics['recent'] as $payment)
                            <tr>
                                <td class="text-nowrap small">{{ $payment['time'] }}</td>
                                <td class="small">{{ $payment['order'] }}</td>
                                <td class="small">{{ $payment['method_label'] }}</td>
                                <td class="text-end small text-nowrap">Rp {{ number_format($payment['amount'], 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $payment['status'] === 'paid' ? 'success' : ($payment['status'] === 'failed' ? 'danger' : 'warning') }}">
                                        {{ $payment['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary py-4">Tidak ada transaksi.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-pie-chart me-2"></i> Performa per Metode</h6>
                    <small class="text-body-secondary">Label mengikuti pengaturan pembayaran yang aktif.</small>
                </div>
                <div class="card-body">
                    @foreach ($analytics['methods'] as $method)
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold small">{{ $method['label'] }}</span>
                                <span class="badge {{ $method['active'] ? 'bg-light-success text-success' : 'bg-light-secondary text-body-secondary' }}">
                                    {{ $method['active'] ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <span class="small text-body-secondary text-nowrap">{{ $method['success_rate'] }}% berhasil</span>
                        </div>
                        <div class="progress" style="height: 6px;" role="progressbar" aria-label="Tingkat berhasil {{ $method['label'] }}" aria-valuenow="{{ $method['success_rate'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-success" style="width: {{ $method['success_rate'] }}%"></div>
                        </div>
                        <div class="d-flex justify-content-between small text-body-secondary mt-1">
                            <span>{{ number_format($method['transactions']) }} transaksi · {{ number_format($method['paid']) }} lunas</span>
                            <span class="fw-semibold text-body">Rp {{ number_format($method['amount'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2"></i> Catatan Laporan</h6>
                </div>
                <div class="card-body small text-body-secondary">
                    <p class="mb-2">Transaksi dikelompokkan berdasarkan gateway dan jenis pembayaran yang tersimpan pada data pembayaran.</p>
                    <p class="mb-2">Omzet hanya menghitung transaksi berstatus lunas.</p>
                    <p class="mb-0">Gunakan halaman <a href="{{ route('system-setting.index') }}">Pengaturan Sistem</a> untuk mengubah nama merchant, rekening, dan kredensial Midtrans.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('after-script')
@if (count($analytics['trend']) > 0)
<script src="{{ asset('dist/assets/extensions/chart.js/chart.umd.js') }}"></script>
<script>
    (function () {
        const canvas = document.getElementById('paymentTrendChart');
        if (!canvas || typeof Chart === 'undefined') return;

        const trend = @json($analytics['trend']);
        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: trend.map((item) => item.label),
                datasets: [
                    {
                        label: 'Transaksi',
                        data: trend.map((item) => item.transactions),
                        borderColor: '#435ebe',
                        backgroundColor: 'rgba(67, 94, 190, 0.12)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Omzet Lunas (Rp)',
                        data: trend.map((item) => item.amount),
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.08)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        ticks: { callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID') },
                        grid: { drawOnChartArea: false }
                    }
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.label + ': ' + Number(context.parsed.y).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    })();
</script>
@endif
@endpush
