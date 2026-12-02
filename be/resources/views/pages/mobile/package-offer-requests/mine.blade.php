@extends('layouts.mobile')

@section('title', 'Permintaan Paket Saya')

@section('content')
<section class="screen active" id="package-offer-requests">
    <div class="px-4 pt-4 pb-5">
        <p class="eyebrow mb-1">Ruang pelanggan</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">Permintaan Paket Saya</h1>
        <p class="small text-muted2 mb-4">Pantau proses peninjauan dan penawaran khusus untuk acara Anda.</p>

        <a href="{{ route('package-offer-requests.create') }}" class="btn btn-sage w-100 py-3 fw-semibold mb-3">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Ajukan Paket Khusus
        </a>

        <div class="d-grid gap-3">
            @forelse ($requests as $packageRequest)
                @php
                    $statusLabel = match ($packageRequest->status) {
                        'submitted' => 'Menunggu ditinjau',
                        'in_review' => 'Sedang ditinjau',
                        'quoted' => 'Penawaran tersedia',
                        'closed' => 'Ditutup',
                        default => 'Dalam proses',
                    };
                    $statusTone = match ($packageRequest->status) {
                        'submitted' => 'bg-warning-subtle text-warning-emphasis',
                        'in_review' => 'bg-info-subtle text-info-emphasis',
                        'quoted' => 'bg-success-subtle text-success-emphasis',
                        default => 'bg-secondary-subtle text-secondary-emphasis',
                    };
                @endphp
                <a href="{{ route('package-offer-requests.show', $packageRequest->uuid) }}"
                    class="app-card d-block p-3 text-decoration-none text-dark">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <span class="badge rounded-pill {{ $statusTone }}">{{ $statusLabel }}</span>
                        <i class="bi bi-arrow-right text-sage" aria-hidden="true"></i>
                    </div>
                    <p class="fw-semibold mt-3 mb-1">
                        {{ \Illuminate\Support\Str::limit($packageRequest->request_details, 110) }}
                    </p>
                    <small class="text-muted2">
                        Diajukan {{ $packageRequest->created_at->translatedFormat('d F Y') }}
                        @if ($packageRequest->event_date)
                            · Acara {{ $packageRequest->event_date->translatedFormat('d F Y') }}
                        @endif
                    </small>
                    @if ($packageRequest->unread_messages_count > 0)
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis d-block mt-2">
                            {{ $packageRequest->unread_messages_count }} pesan baru
                        </span>
                    @endif
                </a>
            @empty
                <div class="app-card text-center p-4">
                    <i class="bi bi-chat-square-text text-sage fs-3" aria-hidden="true"></i>
                    <p class="small fw-semibold mt-2 mb-1">Belum ada permintaan paket</p>
                    <p class="small text-muted2 mb-0">Ceritakan kebutuhan acara Anda agar tim kami dapat menyiapkan penawaran khusus.</p>
                </div>
            @endforelse
        </div>

        @if ($requests->hasPages())
            <div class="d-flex align-items-center justify-content-between mt-4">
                @if ($requests->onFirstPage())
                    <span></span>
                @else
                    <a href="{{ $requests->previousPageUrl() }}" class="filter text-decoration-none">Lebih baru</a>
                @endif
                <span class="small text-muted2">Halaman {{ $requests->currentPage() }} dari {{ $requests->lastPage() }}</span>
                @if ($requests->hasMorePages())
                    <a href="{{ $requests->nextPageUrl() }}" class="filter text-decoration-none">Lebih lama</a>
                @else
                    <span></span>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
