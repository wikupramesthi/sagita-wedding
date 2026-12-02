@extends('layouts.mobile')

@section('title', 'Penawaran Saya')

@section('content')
<section class="screen active" id="package-offers">
    <div class="px-4 pt-4 pb-5">
        <p class="eyebrow mb-1">Ruang pelanggan</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">Penawaran Saya</h1>
        <p class="small text-muted2 mb-4">Tinjau rincian penawaran privat yang disiapkan khusus untuk Anda.</p>

        <div class="d-grid gap-3">
            @forelse ($offers as $offer)
                @php
                    $statusLabel = match ($offer->display_status) {
                        'sent' => 'Menunggu tanggapan Anda',
                        'revision_requested' => 'Sedang ditinjau admin',
                        'accepted' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'expired' => 'Kedaluwarsa',
                        'superseded' => 'Digantikan',
                        default => 'Dalam proses',
                    };
                    $statusTone = match ($offer->display_status) {
                        'sent' => 'bg-warning-subtle text-warning-emphasis',
                        'revision_requested' => 'bg-info-subtle text-info-emphasis',
                        'accepted' => 'bg-success-subtle text-success-emphasis',
                        'rejected', 'expired' => 'bg-secondary-subtle text-secondary-emphasis',
                        default => 'bg-light text-dark',
                    };
                @endphp
                <article class="app-card p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <span class="badge rounded-pill {{ $statusTone }} mb-2">{{ $statusLabel }}</span>
                            <h2 class="h6 fw-semibold mb-1">{{ $offer->title }}</h2>
                        </div>
                        <span class="badge bg-sage-soft text-sage flex-shrink-0">Versi {{ $offer->version }}</span>
                    </div>
                    <p class="small text-muted2 mb-1">
                        <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                        {{ $offer->event_date?->translatedFormat('d F Y') ?? 'Tanggal belum ditentukan' }}
                    </p>
                    <p class="h5 fw-semibold text-sage mb-3">Rp {{ number_format($offer->total_amount, 0, ',', '.') }}</p>
                    @if ($offer->display_status === 'sent')
                        <p class="small text-muted2">Berlaku sampai {{ $offer->expires_at?->translatedFormat('d F Y') }}.</p>
                    @endif
                    <a href="{{ route('package-offers.show', $offer->uuid) }}" class="btn btn-sage w-100">
                        <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>Lihat Penawaran
                    </a>
                </article>
            @empty
                <div class="app-card text-center p-4">
                    <i class="bi bi-file-earmark-text text-sage fs-3" aria-hidden="true"></i>
                    <p class="small fw-semibold mt-2 mb-1">Belum ada penawaran khusus</p>
                    <p class="small text-muted2 mb-0">Penawaran yang disiapkan tim Sagita akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        @if ($offers->hasPages())
            <div class="d-flex align-items-center justify-content-between mt-4">
                @if ($offers->onFirstPage())
                    <span></span>
                @else
                    <a href="{{ $offers->previousPageUrl() }}" class="filter text-decoration-none">Lebih baru</a>
                @endif
                <span class="small text-muted2">Halaman {{ $offers->currentPage() }} dari {{ $offers->lastPage() }}</span>
                @if ($offers->hasMorePages())
                    <a href="{{ $offers->nextPageUrl() }}" class="filter text-decoration-none">Lebih lama</a>
                @else
                    <span></span>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
