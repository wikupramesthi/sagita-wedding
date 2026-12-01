<x-mail::message>
# Laporan Analytics Pembayaran

**Periode:** {{ $analytics['period_label'] ?? '-' }}

- Total transaksi: **{{ number_format($analytics['summary']['total'] ?? 0) }}**
- Lunas: **{{ number_format($analytics['summary']['paid'] ?? 0) }}**
- Menunggu: **{{ number_format($analytics['summary']['pending'] ?? 0) }}**
- Gagal: **{{ number_format($analytics['summary']['failed'] ?? 0) }}**
- Omzet lunas: **Rp {{ number_format($analytics['summary']['amount'] ?? 0, 0, ',', '.') }}**
- Omzet netto: **Rp {{ number_format($analytics['summary']['net_amount'] ?? 0, 0, ',', '.') }}**

<x-mail::button :url="route('analytics.payments.index')">
Buka Dashboard
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
