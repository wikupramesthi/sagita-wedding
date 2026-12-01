<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analytics Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; margin: 24px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        h2 { font-size: 11px; margin: 16px 0 6px; }
        .meta { color: #666; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 5px 6px; text-align: left; }
        th { background: #f1f3f8; font-weight: bold; }
        .right { text-align: right; }
        .center { text-align: center; }
        .summary td { width: 25%; }
        .summary .value { font-size: 13px; font-weight: bold; }
        .note { margin-top: 14px; color: #666; }
    </style>
</head>
<body>
    <h1>Laporan Analytics Pembayaran</h1>
    <div class="meta">
        Periode: {{ $analytics['period_label'] }}<br>
        Metode: {{ $analytics['filters']['method'] === 'all' ? 'Semua' : str_replace('_', ' ', ucfirst($analytics['filters']['method'])) }}
        &nbsp;·&nbsp;
        Status: {{ $analytics['filters']['status'] === 'all' ? 'Semua' : ucfirst($analytics['filters']['status']) }}
        &nbsp;·&nbsp;
        Dicetak: {{ now()->translatedFormat('d M Y H:i') }}
    </div>

    <h2>Ringkasan</h2>
    <table class="summary">
        <tr>
            <th>Total Transaksi</th>
            <th>Lunas</th>
            <th>Menunggu</th>
            <th>Gagal</th>
        </tr>
        <tr>
            <td class="value">{{ number_format($analytics['summary']['total']) }}</td>
            <td class="value">{{ number_format($analytics['summary']['paid']) }}</td>
            <td class="value">{{ number_format($analytics['summary']['pending']) }}</td>
            <td class="value">{{ number_format($analytics['summary']['failed']) }}</td>
        </tr>
        <tr>
            <th>Omzet Lunas</th>
            <th>Rata-rata Lunas</th>
            <th>Tingkat Berhasil</th>
            <th>Status Data</th>
        </tr>
        <tr>
            <td class="value">Rp {{ number_format($analytics['summary']['amount'], 0, ',', '.') }}</td>
            <td class="value">Rp {{ number_format($analytics['summary']['average'], 0, ',', '.') }}</td>
            <td class="value">{{ $analytics['summary']['success_rate'] }}%</td>
            <td class="value">{{ $analytics['summary']['truncated'] ? 'Terbatas' : 'Lengkap' }}</td>
        </tr>
    </table>

    <h2>Performa per Metode</h2>
    <table>
        <thead>
            <tr>
                <th>Metode</th>
                <th>Status</th>
                <th class="right">Transaksi</th>
                <th class="right">Lunas</th>
                <th class="right">Menunggu</th>
                <th class="right">Gagal</th>
                <th class="right">Omzet</th>
                <th class="right">Berhasil</th>
            </tr>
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
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="right">Transaksi</th>
                <th class="right">Lunas</th>
                <th class="right">Omzet</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($analytics['trend'] as $day)
            <tr>
                <td>{{ $day['date'] }}</td>
                <td class="right">{{ number_format($day['transactions']) }}</td>
                <td class="right">{{ number_format($day['paid']) }}</td>
                <td class="right">Rp {{ number_format($day['amount'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="center">Tidak ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Transaksi Terakhir</h2>
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pesanan</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="right">Jumlah</th>
            </tr>
        </thead>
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

    <p class="note">Laporan ini dihasilkan otomatis dari data pembayaran. Omzet hanya menghitung transaksi berstatus lunas.</p>
</body>
</html>
