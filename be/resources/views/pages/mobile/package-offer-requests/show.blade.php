@extends('layouts.mobile')

@section('title', 'Detail Permintaan Paket')

@section('content')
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
<section class="screen active" id="package-offer-request-detail">
    <div class="px-4 pt-4 pb-5">
        <a href="{{ route('package-offer-requests.mine') }}"
            class="text-dark text-decoration-none d-inline-flex align-items-center mb-3">
            <i class="bi bi-arrow-left fs-5"></i>
            <span class="ms-2 small fw-semibold">Kembali ke permintaan saya</span>
        </a>

        <p class="eyebrow mb-1">Permintaan privat</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">Detail Permintaan Paket</h1>
        <span class="badge rounded-pill {{ $statusTone }}">{{ $statusLabel }}</span>

        <div class="app-card p-3 mt-4">
            <h2 class="h6 fw-semibold mb-3">
                <i class="bi bi-card-text me-2 text-sage" aria-hidden="true"></i>Kebutuhan acara
            </h2>
            <dl class="mb-0">
                <div class="mb-3">
                    <dt class="small text-muted2 fw-normal">Tanggal acara</dt>
                    <dd class="small fw-semibold mb-0">{{ $packageRequest->event_date?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</dd>
                </div>
                <div class="mb-3">
                    <dt class="small text-muted2 fw-normal">Jumlah tamu</dt>
                    <dd class="small fw-semibold mb-0">{{ $packageRequest->guest_count ? number_format($packageRequest->guest_count, 0, ',', '.').' orang' : 'Belum ditentukan' }}</dd>
                </div>
                <div class="mb-3">
                    <dt class="small text-muted2 fw-normal">Lokasi</dt>
                    <dd class="small fw-semibold mb-0">{{ $packageRequest->venue_note ?: 'Belum ditentukan' }}</dd>
                </div>
                <div class="mb-3">
                    <dt class="small text-muted2 fw-normal">Anggaran</dt>
                    <dd class="small fw-semibold mb-0">
                        @if ($packageRequest->budget_min !== null || $packageRequest->budget_max !== null)
                            @if ($packageRequest->budget_min !== null)Rp {{ number_format($packageRequest->budget_min, 0, ',', '.') }}@endif
                            @if ($packageRequest->budget_min !== null && $packageRequest->budget_max !== null) – @endif
                            @if ($packageRequest->budget_max !== null)Rp {{ number_format($packageRequest->budget_max, 0, ',', '.') }}@endif
                        @else
                            Belum ditentukan
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="small text-muted2 fw-normal">Kebutuhan khusus</dt>
                    <dd class="small mb-0 text-break" style="white-space: pre-line">{{ $packageRequest->request_details }}</dd>
                </div>
            </dl>
            <small class="d-block text-muted2 mt-3">Diajukan {{ $packageRequest->created_at->translatedFormat('d F Y, H:i') }}</small>

            @if ($packageRequest->attachments->isNotEmpty())
                <hr>
                <h3 class="small fw-semibold">Lampiran pendukung</h3>
                <div class="d-grid gap-2">
                    @foreach ($packageRequest->attachments as $attachment)
                        <a href="{{ route('package-offer-requests.attachments.download', [$packageRequest->uuid, $attachment->uuid]) }}"
                            class="border rounded-3 p-2 text-decoration-none d-flex justify-content-between gap-2">
                            <span class="small text-break"><i class="bi bi-paperclip me-1"></i>{{ $attachment->original_name }}</span>
                            <small class="text-muted2 flex-shrink-0">{{ number_format($attachment->size_bytes / 1048576, 2, ',', '.') }} MB</small>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($packageRequest->offer && $packageRequest->offer->status !== 'draft')
            <a href="{{ route('package-offers.show', $packageRequest->offer->uuid) }}"
                class="btn btn-outline-primary w-100 mt-3">Buka Penawaran</a>
        @endif

        <div class="app-card p-3 mt-3">
            <h2 class="h6 fw-semibold mb-1">
                <i class="bi bi-chat-dots me-2 text-sage" aria-hidden="true"></i>Percakapan
            </h2>
            <p class="small text-muted2 mb-3">Pesan di sini dapat dilihat oleh Anda dan tim Sagita.</p>

            @forelse ($packageRequest->messages as $message)
                <article class="border rounded-3 p-3 mb-3 {{ $message->actor_uuid === $packageRequest->user_uuid ? 'bg-light' : 'bg-white' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <strong class="small">{{ $message->actor?->name ?? ($message->actor_uuid === $packageRequest->user_uuid ? 'Anda' : 'Tim Sagita') }}</strong>
                        <small class="text-muted2 text-end">{{ $message->created_at?->translatedFormat('d M Y, H:i') }}</small>
                    </div>
                    <div class="small text-break" style="white-space: pre-line">{{ $message->body }}</div>
                </article>
            @empty
                <p class="small text-muted2 mb-3">Belum ada pesan. Tim kami akan menghubungi Anda di sini.</p>
            @endforelse

            @if ($canReply)
                @if ($packageRequest->status === 'closed')
                    <div class="alert alert-info small py-2">Mengirim pesan akan membuka kembali permintaan ini.</div>
                @endif
                <form method="POST" action="{{ route('package-offer-requests.messages.store', $packageRequest->uuid) }}">
                    @csrf
                    <label for="request-message" class="form-label small fw-semibold">Kirim tindak lanjut</label>
                    <textarea id="request-message" name="message" rows="4" minlength="3" maxlength="5000"
                        class="form-control" required>{{ old('message') }}</textarea>
                    @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-sage w-100 py-2 mt-3">
                        <i class="bi bi-send me-1" aria-hidden="true"></i>
                        {{ $packageRequest->status === 'closed' ? 'Kirim dan buka kembali' : 'Kirim pesan' }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
