@extends('layouts.mobile')

@section('title', 'Ajukan Paket Khusus')

@section('content')
<section class="screen active" id="package-offer-request-create">
    <div class="px-4 pt-4 pb-5">
        <a href="{{ route('package-offer-requests.mine') }}"
            class="text-dark text-decoration-none d-inline-flex align-items-center mb-3">
            <i class="bi bi-arrow-left fs-5"></i>
            <span class="ms-2 small fw-semibold">Kembali ke permintaan saya</span>
        </a>

        <p class="eyebrow mb-1">Permintaan privat</p>
        <h1 class="fw-semibold mb-2" style="font-size: 28px;">Ceritakan kebutuhan acara Anda</h1>
        <p class="small text-muted2 mb-4">
            Tim Sagita akan meninjau kebutuhan ini dan menyiapkan penawaran khusus yang hanya dapat Anda lihat.
        </p>

        <form method="POST" action="{{ route('package-offer-requests.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="app-card overflow-hidden p-3">
                <h2 class="h6 fw-semibold mb-3">
                    <i class="bi bi-calendar-heart me-2 text-sage" aria-hidden="true"></i>
                    Detail acara dan kebutuhan
                </h2>

                <div class="mb-3">
                    <label for="event_date" class="form-label small fw-semibold">Tanggal acara</label>
                    <input id="event_date" type="date" name="event_date" min="{{ now()->toDateString() }}"
                        value="{{ old('event_date') }}" class="form-control @error('event_date') is-invalid @enderror">
                    @error('event_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="guest_count" class="form-label small fw-semibold">Perkiraan jumlah tamu</label>
                    <input id="guest_count" type="number" name="guest_count" min="1" max="100000"
                        value="{{ old('guest_count') }}" class="form-control @error('guest_count') is-invalid @enderror">
                    @error('guest_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="venue_note" class="form-label small fw-semibold">Lokasi atau kota acara</label>
                    <input id="venue_note" name="venue_note" maxlength="1000" value="{{ old('venue_note') }}"
                        class="form-control @error('venue_note') is-invalid @enderror" placeholder="Contoh: Jakarta Selatan">
                    @error('venue_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="budget_min" class="form-label small fw-semibold">Anggaran minimum (Rp)</label>
                    <input id="budget_min" type="number" name="budget_min" min="0" max="1000000000000"
                        value="{{ old('budget_min') }}" class="form-control @error('budget_min') is-invalid @enderror">
                    @error('budget_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="budget_max" class="form-label small fw-semibold">Anggaran maksimum (Rp)</label>
                    <input id="budget_max" type="number" name="budget_max" min="0" max="1000000000000"
                        value="{{ old('budget_max') }}" class="form-control @error('budget_max') is-invalid @enderror">
                    @error('budget_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="request_details" class="form-label small fw-semibold">
                        Kebutuhan dan permintaan khusus <span class="text-danger">*</span>
                    </label>
                    <textarea id="request_details" name="request_details" rows="5" maxlength="5000" minlength="20"
                        required class="form-control @error('request_details') is-invalid @enderror"
                        placeholder="Ceritakan layanan yang dibutuhkan, konsep acara, hal yang penting bagi Anda, dan permintaan lainnya.">{{ old('request_details') }}</textarea>
                    @error('request_details')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Jelaskan sedetail mungkin agar penawaran yang dibuat lebih sesuai.</div>
                </div>

                <div>
                    <label for="attachments" class="form-label small fw-semibold">
                        Lampiran pendukung <span class="text-muted fw-normal">(opsional)</span>
                    </label>
                    <input id="attachments" type="file" name="attachments[]" multiple
                        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                        class="form-control @error('attachments') is-invalid @enderror @error('attachments.*') is-invalid @enderror">
                    @error('attachments')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('attachments.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Maksimal 5 berkas JPG, PNG, atau PDF; ukuran setiap berkas paling besar 10 MB.</div>
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-sage py-3 fw-semibold">
                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Permintaan
                </button>
                <a href="{{ route('package-offer-requests.mine') }}" class="btn btn-outline-secondary py-2">Batal</a>
            </div>
        </form>
    </div>
</section>
@endsection
