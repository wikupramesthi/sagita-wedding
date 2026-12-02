@extends('layouts.mobile')

@section('title', 'Detail Penawaran Khusus')

@section('content')
@php
    $statusLabel = match ($offer->display_status) {
        'draft' => 'Draf',
        'sent' => 'Menunggu tanggapan Anda',
        'revision_requested' => 'Sedang ditinjau admin',
        'accepted' => 'Disetujui',
        'rejected' => 'Ditolak',
        'expired' => 'Kedaluwarsa',
        'superseded' => 'Digantikan versi baru',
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
<section class="screen active" id="package-offer-detail">
    <div class="px-4 pt-4 pb-5">
        <a href="{{ route('package-offers.mine') }}"
            class="text-dark text-decoration-none d-inline-flex align-items-center mb-3">
            <i class="bi bi-arrow-left fs-5"></i>
            <span class="ms-2 small fw-semibold">Kembali ke Penawaran Saya</span>
        </a>

        <p class="eyebrow mb-1">Penawaran privat</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">{{ $offer->title }}</h1>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge rounded-pill {{ $statusTone }}">{{ $statusLabel }}</span>
            <span class="badge bg-sage-soft text-sage">Versi {{ $offer->version }}</span>
        </div>
        <p class="small text-muted2 mt-3 mb-0">
            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
            {{ $offer->event_date?->translatedFormat('d F Y') ?? 'Tanggal belum ditentukan' }}
            @if ($offer->guest_count)
                <span class="mx-1">·</span><i class="bi bi-people me-1" aria-hidden="true"></i>
                {{ number_format($offer->guest_count, 0, ',', '.') }} tamu
            @endif
        </p>

        <div class="app-card p-3 mt-4">
            <h2 class="h6 fw-semibold mb-3">
                <i class="bi bi-card-text me-2 text-sage" aria-hidden="true"></i>Ringkasan acara
            </h2>
            <div class="mb-3">
                <div class="small text-muted2">Lokasi acara</div>
                <div class="small fw-semibold">{{ $offer->venue_note ?: 'Akan dikonfirmasi' }}</div>
            </div>
            @if ($offer->description)
                <div class="mb-3">
                    <div class="small text-muted2">Rincian dan kebutuhan</div>
                    <div class="small text-break" style="white-space: pre-line">{{ $offer->description }}</div>
                </div>
            @endif
            @if ($offer->customer_note)
                <div class="alert alert-light border small mb-0"><strong>Catatan untuk Anda:</strong><br>{{ $offer->customer_note }}</div>
            @endif
            @if ($offer->revision_note)
                <div class="alert alert-info small mt-3 mb-0"><strong>Permintaan revisi:</strong><br>{{ $offer->revision_note }}</div>
            @endif
            @if ($offer->status === 'rejected' && $offer->rejection_reason)
                <div class="alert alert-light border small mt-3 mb-0">
                    <strong>Alasan penolakan:</strong>
                    {{ ['price' => 'Anggaran atau harga', 'services' => 'Layanan yang ditawarkan', 'date' => 'Tanggal atau jadwal', 'other' => 'Alasan lainnya'][$offer->rejection_reason] ?? 'Alasan lainnya' }}
                    @if ($offer->rejection_note)<div class="mt-1">{{ $offer->rejection_note }}</div>@endif
                </div>
            @endif
        </div>

        @foreach ($offer->options as $option)
            <article class="app-card overflow-hidden mt-3">
                <div class="p-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <h2 class="h6 fw-semibold mb-1">{{ $option->label }}</h2>
                            @if ($option->description)
                                <p class="small text-muted2 mb-0">{{ $option->description }}</p>
                            @endif
                        </div>
                        @if ($offer->selected_option_uuid === $option->uuid)
                            <span class="badge bg-success-subtle text-success-emphasis flex-shrink-0">Pilihan Anda</span>
                        @endif
                    </div>
                </div>
                <div class="p-3">
                    <h3 class="small fw-semibold mb-2">Rincian layanan</h3>
                    <div class="d-grid gap-2">
                        @foreach ($option->items as $item)
                            <div class="border-bottom pb-2">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="small fw-semibold">{{ $item->name }}</span>
                                    <span class="small text-nowrap">×{{ number_format($item->quantity, 0, ',', '.') }}</span>
                                </div>
                                @if ($item->description)
                                    <p class="small text-muted2 mb-1">{{ $item->description }}</p>
                                @endif
                                <div class="small text-muted2">Rp {{ number_format($item->unit_price, 0, ',', '.') }} / item</div>
                                <div class="small fw-semibold text-end">Rp {{ number_format($item->line_total, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between small mt-3"><span>Subtotal</span><span>Rp {{ number_format($option->subtotal_amount, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between small mt-1"><span>Diskon</span><span>− Rp {{ number_format($option->discount_amount, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between fw-bold border-top mt-2 pt-2"><span>Total</span><span>Rp {{ number_format($option->total_amount, 0, ',', '.') }}</span></div>
                    <div class="small text-sage mt-3"><i class="bi bi-wallet2 me-1" aria-hidden="true"></i><strong>DP awal:</strong> {{ $option->deposit_percentage }}%</div>
                    @if ($option->payment_terms_note)
                        <p class="small mt-2 mb-0"><strong>Ketentuan pembayaran:</strong> {{ $option->payment_terms_note }}</p>
                    @endif
                    @if ($offer->status === 'sent')
                        <p class="small text-muted2 mt-2 mb-0">Berlaku sampai {{ $offer->expires_at?->translatedFormat('d F Y, H:i') }}.</p>
                    @endif

                    @if ($isLatest && $offer->status === 'sent')
                        <form method="POST" action="{{ route('package-offers.respond', $offer->uuid) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="action" value="accept">
                            <input type="hidden" name="option_uuid" value="{{ $option->uuid }}">
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Pilih {{ $option->label }} dan lanjut
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach

        @if ($isLatest && $offer->status === 'sent')
            <div class="app-card p-3 mt-3">
                <h2 class="h6 fw-semibold mb-1">Bagaimana pendapat Anda?</h2>
                <p class="small text-muted2">Ajukan revisi atau sampaikan alasan jika tidak ingin melanjutkan.</p>
                <form method="POST" action="{{ route('package-offers.respond', $offer->uuid) }}">
                    @csrf
                    <input type="hidden" name="action" value="request_revision">
                    <label for="revision_note" class="form-label small fw-semibold">Apa yang ingin diubah?</label>
                    <textarea id="revision_note" name="revision_note" rows="3" maxlength="3000"
                        class="form-control @error('revision_note') is-invalid @enderror" required>{{ old('revision_note') }}</textarea>
                    @error('revision_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-outline-primary w-100 mt-2">
                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Minta revisi
                    </button>
                </form>

                <hr>
                <form method="POST" action="{{ route('package-offers.respond', $offer->uuid) }}"
                    onsubmit="return confirm('Tolak penawaran ini?')">
                    @csrf
                    <input type="hidden" name="action" value="reject">
                    <label for="rejection_reason" class="form-label small fw-semibold">Alasan penolakan</label>
                    <select id="rejection_reason" name="rejection_reason" class="form-select mb-2">
                        <option value="price">Anggaran atau harga</option>
                        <option value="services">Layanan yang ditawarkan</option>
                        <option value="date">Tanggal atau jadwal</option>
                        <option value="other">Alasan lainnya</option>
                    </select>
                    <textarea name="rejection_note" rows="2" maxlength="2000" class="form-control mb-2"
                        placeholder="Catatan tambahan (opsional)"></textarea>
                    <button type="submit" class="btn btn-outline-danger w-100">
                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tolak penawaran
                    </button>
                </form>
            </div>
        @elseif ($offer->status === 'accepted')
            <div class="app-card p-3 mt-3 text-center">
                <i class="bi bi-check-circle-fill text-success fs-2" aria-hidden="true"></i>
                <h2 class="h6 fw-semibold mt-2">Penawaran disetujui</h2>
                @if ($activeOrder)
                    <a href="{{ route('orders.show', $activeOrder->uuid) }}" class="btn btn-success w-100 mt-2">
                        <i class="bi bi-receipt me-1" aria-hidden="true"></i>Lihat pesanan
                    </a>
                @else
                    <a href="{{ route('package-offers.checkout', $offer->uuid) }}" class="btn btn-success w-100 mt-2">
                        <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>Lanjutkan ke checkout
                    </a>
                @endif
            </div>
        @elseif ($offer->display_status === 'expired')
            <div class="alert alert-secondary mt-3">Penawaran ini sudah kedaluwarsa. Hubungi admin untuk meminta penawaran baru.</div>
        @endif

        @if ($versions->count() > 1)
            <div class="app-card p-3 mt-3">
                <h2 class="h6 fw-semibold mb-3">
                    <i class="bi bi-clock-history me-2 text-sage" aria-hidden="true"></i>Riwayat versi penawaran
                </h2>
                <div class="d-grid gap-2">
                    @foreach ($versions as $version)
                        <a href="{{ route('package-offers.show', $version->uuid) }}"
                            class="border rounded-3 p-3 text-decoration-none text-dark">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>Versi {{ $version->version }}</strong>
                                <span class="small text-muted2">{{ ['draft' => 'Draf', 'sent' => 'Terkirim', 'accepted' => 'Disetujui', 'rejected' => 'Ditolak', 'expired' => 'Kedaluwarsa', 'superseded' => 'Digantikan', 'revision_requested' => 'Menunggu revisi'][$version->status] ?? 'Dalam proses' }}</span>
                            </div>
                            <div class="small mt-1">{{ $version->title }}</div>
                            <div class="small text-muted2 mt-1">
                                Rp {{ number_format($version->total_amount, 0, ',', '.') }}
                                · {{ $version->created_at?->translatedFormat('d M Y') }}
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
