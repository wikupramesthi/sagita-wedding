<?php
$fmt = fn($n) => 'Rp '.number_format((float)$n,0,',','.');
?><!doctype html><html><body style="font-family:Arial,sans-serif;color:#222;line-height:1.5">
<h2 style="margin-bottom:4px">Laporan Analytics Pembayaran</h2>
<p style="margin-top:0;color:#666">Periode: {{ $analytics['period_label'] ?? '-' }}</p>
<table cellpadding="6" cellspacing="0" style="border-collapse:collapse">
<tr><td>Total transaksi</td><td><strong>{{ number_format($analytics['summary']['total'] ?? 0) }}</strong></td></tr>
<tr><td>Lunas</td><td><strong>{{ number_format($analytics['summary']['paid'] ?? 0) }}</strong></td></tr>
<tr><td>Menunggu</td><td><strong>{{ number_format($analytics['summary']['pending'] ?? 0) }}</strong></td></tr>
<tr><td>Gagal</td><td><strong>{{ number_format($analytics['summary']['failed'] ?? 0) }}</strong></td></tr>
<tr><td>Omzet lunas</td><td><strong>{{ $fmt($analytics['summary']['amount'] ?? 0) }}</strong></td></tr>
<tr><td>Refund</td><td><strong>{{ $fmt($analytics['summary']['refund_amount'] ?? 0) }}</strong></td></tr>
<tr><td>Omzet netto</td><td><strong>{{ $fmt($analytics['summary']['net_amount'] ?? 0) }}</strong></td></tr>
</table>
<p><a href="{{ route('analytics.payments.index') }}" style="display:inline-block;padding:10px 14px;background:#1f6feb;color:#fff;text-decoration:none;border-radius:6px">Buka Dashboard</a></p>
<p style="color:#666;font-size:12px">Lampiran PDF berisi rincian laporan.</p>
</body></html>
