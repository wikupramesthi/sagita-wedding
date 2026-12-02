@extends('layouts.mobile')

@section('title', 'Checkout Penawaran Khusus')

@section('content')
<section class="screen active" id="package-offer-checkout">
    <div class="px-4 pt-4 pb-5">
        <a href="{{ route('package-offers.show', $offer->uuid) }}"
            class="text-dark text-decoration-none d-inline-flex align-items-center mb-3">
            <i class="bi bi-arrow-left fs-5"></i>
            <span class="ms-2 small fw-semibold">Kembali ke penawaran</span>
        </a>

        <p class="eyebrow mb-1">Langkah terakhir</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">Konfirmasi pesanan</h1>
        <p class="small text-muted2 mb-4">{{ $offer->title }} · {{ $selectedOption->label }} · Versi {{ $offer->version }}</p>

        <div class="app-card overflow-hidden">
            <div class="p-3 border-bottom">
                <h2 class="h6 fw-semibold mb-0">
                    <i class="bi bi-card-checklist me-2 text-sage" aria-hidden="true"></i>Ringkasan pilihan
                </h2>
            </div>
            <div class="p-3">
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="small text-muted2">Tanggal acara</div>
                        <div class="small fw-semibold">{{ $offer->event_date?->translatedFormat('d F Y') }}</div>
                    </div>
                    <div class="col-6">
                        <div class="small text-muted2">Lokasi</div>
                        <div class="small fw-semibold">{{ $offer->venue_note ?: 'Akan dikonfirmasi' }}</div>
                    </div>
                </div>

                <h3 class="small fw-semibold mb-2">{{ $selectedOption->label }}</h3>
                @if ($selectedOption->description)
                    <p class="small text-muted2">{{ $selectedOption->description }}</p>
                @endif
                <div class="d-grid gap-2">
                    @foreach ($selectedOption->items as $item)
                        <div class="border-bottom pb-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <span class="small fw-semibold">{{ $item->name }}</span>
                                <span class="small text-nowrap">×{{ number_format($item->quantity, 0, ',', '.') }}</span>
                            </div>
                            <div class="small text-muted2 mt-1">Rp {{ number_format($item->line_total, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-between small mt-3">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($selectedOption->subtotal_amount, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between small mt-2">
                    <span>Diskon khusus</span>
                    <span>− Rp {{ number_format($selectedOption->discount_amount, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between border-top mt-3 pt-3 fw-bold">
                    <span>Total</span>
                    <span>Rp {{ number_format($selectedOption->total_amount, 0, ',', '.') }}</span>
                </div>

                <div class="alert alert-info border-0 small mt-3 mb-3">
                    <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                    DP {{ $selectedOption->deposit_percentage }}% yang dibayar sekarang:
                    <strong>Rp {{ number_format($dueNow, 0, ',', '.') }}</strong>.
                    Tanggal acara ditahan sementara selama pesanan menunggu pembayaran dan baru dikonfirmasi setelah DP diverifikasi.
                    @if ($selectedOption->payment_terms_note)
                        <div class="mt-2">{{ $selectedOption->payment_terms_note }}</div>
                    @endif
                </div>

                <form method="POST" action="{{ route('package-offers.checkout.store', $offer->uuid) }}">
                    @csrf
                    <button type="submit" class="btn btn-success w-100 py-3 fw-semibold">
                        <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>Buat Pesanan dan Lanjutkan Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
