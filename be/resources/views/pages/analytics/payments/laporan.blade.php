<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analytics Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 2px; color: #111827; }
        h2 { font-size: 11px; margin: 16px 0 6px; color: #374151; text-transform: uppercase; letter-spacing: .4px; }
        .meta { color: #6b7280; margin-bottom: 14px; line-height: 1.5; }
        .exec { background: #f8fafc; border: 1px solid #e5e7eb; padding: 10px 12px; border-radius: 6px; margin-bottom: 12px; }
        .exec strong { color: #111827; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-weight: bold; color: #374151; }
        .right { text-align: right; }
        .center { text-align: center; }
        .summary td { width: 25%; }
        .summary .value { font-size: 12px; font-weight: bold; color: #111827; }
        .muted { color: #6b7280; font-size: 8px; }
        .note { margin-top: 14px; color: #6b7280; font-size: 8px; }
    </style>
</head>
<body>
    @php
        $summary = $analytics['summary'];
        $topMethod = collect($analytics['methods'])->sortByDesc('amount')->first();
    @endphp
    <h1>Laporan Analytics Pembayaran</h1>
    <div class="meta">
        Periode: {{ $analytics['period_label'] }} · Perbandingan: {{ $analytics['previous_period_label'] }}<br>
        Filter: Metode {{ $analytics['filters']['method'] === 'all' ? 'Semua' : str_replace('_', ' ', ucfirst($analytics['filters']['method'])) }},
        Status {{ $analytics['filters']['status'] === 'all' ? 'Semua' : ucfirst($analytics['filters']['status']) }}
        · Dicetak: {{ now()->translatedFormat('d M Y H:i') }}
    </div>

    <div class="exec">
        <strong>Ringkasan eksekutif:</strong>
        Omzet lunas Rp {{ number_format($summary['amount'], 0, ',', '.') }} dari {{ number_format($summary['paid']) }} transaksi lunas (tingkat berhasil {{ $summary['success_rate'] }}%).
        @if($topMethod)
            Metode terbaik: {{ $topMethod['label'] }} (Rp {{ number_format($topMethod['amount'], 0, ',', '.') }}).
        @endif
        Pending {{ number_format($summary['pending']) }}, gagal {{ number_format($summary['failed']) }}.
    </div>

    <h2>Ringkasan KPI</h2>
    <table class="summary">
        <tr><th>Total Transaksi</th><th>Lunas</th><th>Menunggu</th><th>Gagal</th></tr>
        <tr>
            <td class="value">{{ number_format($summary['total']) }}<div class="muted">Sebelumnya {{ number_format($analytics['previous_summary']['total']) }}</div></td>
            <td class="value">{{ number_format($summary['paid']) }}<div class="muted">Sebelumnya {{ number_format($analytics['previous_summary']['paid']) }}</div></td>
            <td class="value">{{ number_format($summary['pending']) }}<div class="muted">Sebelumnya {{ number_format($analytics['previous_summary']['pending']) }}</div></td>
            <td class="value">{{ number_format($summary['failed']) }}<div class="muted">Sebelumnya {{ number_format($analytics['previous_summary']['failed']) }}</div></td>
        </tr>
        <tr><th>Omzet Lunas</th><th>Rata-rata Lunas</th><th>Tingkat Berhasil</th><th>Status Data</th></tr>
        <tr>
            <td class="value">Rp {{ number_format($summary['amount'], 0, ',', '.') }}</td>
            <td class="value">Rp {{ number_format($summary['average'], 0, ',', '.') }}</td>
            <td class="value">{{ $summary['success_rate'] }}%</td>
            <td class="value">{{ ($analytics['truncated'] ?? false) ? 'Terbatas' : 'Lengkap' }}</td>
        </tr>
    </table>

    <h2>Insight Otomatis</h2>
    <table>
        <thead><tr><th>Insight</th><th>Nilai</th><th>Keterangan</th></tr></thead>
        <tbody>
            @forelse ($analytics['insights'] as $insight)
            <tr><td>{{ $insight['title'] }}</td><td>{{ $insight['value'] }}</td><td>{{ $insight['description'] }}</td></tr>
            @empty
            <tr><td colspan="3" class="center">Belum ada insight.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Performa per Metode</h2>
    <table>
        <thead>
            <tr><th>Metode</th><th>Status</th><th class="right">Transaksi</th><th class="right">Lunas</th><th class="right">Menunggu</th><th class="right">Gagal</th><th class="right">Omzet</th><th class="right">Berhasil</th></tr>
        </thead>
        <tbody>
            @foreach ($analytics['methods'] as $method)
            <tr>
                <td>{{ $method['label'] }}</td>
                <td class="center">{{ $method['active'] ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="right">{{ number_format($method['transactions']) }}</td>
                <td class="right">{{ number_format($method['paid']) }}</td>
                <td class="right">{{ number_format($method['pending']) }}</td>
                <td class="right">{{ number_format($method['failed']) }}</td>
                <td class="right">Rp {{ number_format($method['amount'], 0, ',', '.') }}</td>
                <td class="right">{{ $method['success_rate'] }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Tren Harian</h2>
    <table>
        <thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Lunas</th><th class="right">Omzet</th></tr></thead>
        <tbody>
            @forelse ($analytics['trend'] as $day)
            <tr><td>{{ $day['date'] }}</td><td class="right">{{ number_format($day['transactions']) }}</td><td class="right">{{ number_format($day['paid']) }}</td><td class="right">Rp {{ number_format($day['amount'], 0, ',', '.') }}</td></tr>
            @empty
            <tr><td colspan="4" class="center">Tidak ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Transaksi Terakhir</h2>
    <table>
        <thead><tr><th>Waktu</th><th>Pesanan</th><th>Metode</th><th>Status</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($analytics['recent'] as $payment)
            <tr>
                <td>{{ $payment['time'] }}</td>
                <td>{{ $payment['order'] }}</td>
                <td>{{ $payment['method_label'] }}</td>
                <td class="center">{{ $payment['status_label'] }}</td>
                <td class="right">Rp {{ number_format($payment['amount'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="center">Tidak ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">Laporan ini dibuat otomatis. Omzet hanya menghitung transaksi lunas. Gunakan filter aktif untuk konteks pengambilan keputusan.</p>
</body>
</html>
