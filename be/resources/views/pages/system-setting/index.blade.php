@extends('layouts.app')
@section('title', 'Pengaturan Sistem')

@section('breadcrumb')
<x-breadcrumb title="Pengaturan Sistem" page="Pengaturan Sistem" active="Pengaturan Pembayaran" route="{{ route('system-setting.index') }}" />
@endsection

@section('content')
<section class="section">
    @if (session('success'))
    <div class="alert alert-success alert-dismissible mb-3 mt-3 fade show" role="alert">
        <span class="alert-text text-white">{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    @if (session('error'))
    <div class="alert alert-danger alert-dismissible mb-3 mt-3 fade show" role="alert">
        <span class="alert-text text-white">{{ session('error') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    @if ($errors->any())
    <div class="alert alert-danger alert-dismissible mb-3 fade show" role="alert">
        <span class="alert-text text-white">Mohon periksa kembali isian yang ditandai.</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <form id="system-setting-form" action="{{ route('system-setting.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-credit-card-2-front me-2"></i> API Midtrans</h6>
                            <small class="text-body-secondary">Pembayaran otomatis melalui Snap Midtrans.</small>
                        </div>
                        <span class="badge {{ $setting->midtrans_enabled ? 'bg-success' : 'bg-secondary' }}">
                            {{ $setting->midtrans_enabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="midtrans_enabled" name="midtrans_enabled" value="1" data-toggle-section="midtrans-fields" @checked(old('midtrans_enabled', $setting->midtrans_enabled))>
                            <label class="form-check-label fw-semibold" for="midtrans_enabled">Aktifkan pembayaran Midtrans</label>
                        </div>
                        <div id="midtrans-fields" class="row g-3 {{ $setting->midtrans_enabled ? '' : 'd-none' }}">
                            <div class="col-12 col-md-6">
                                <label for="midtrans_environment" class="form-label fw-semibold">Lingkungan</label>
                                <select id="midtrans_environment" name="midtrans_environment" class="form-select @error('midtrans_environment') is-invalid @enderror">
                                    @foreach (['sandbox' => 'Sandbox (uji coba)', 'production' => 'Production'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('midtrans_environment', $setting->midtrans_environment) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('midtrans_environment')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="midtrans_merchant_id" class="form-label fw-semibold">Merchant ID</label>
                                <input type="text" id="midtrans_merchant_id" name="midtrans_merchant_id" class="form-control @error('midtrans_merchant_id') is-invalid @enderror" value="{{ old('midtrans_merchant_id', $setting->midtrans_merchant_id) }}" placeholder="G012345678" autocomplete="off">
                                @error('midtrans_merchant_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="midtrans_client_key" class="form-label fw-semibold">Client Key</label>
                                <input type="text" id="midtrans_client_key" name="midtrans_client_key" class="form-control @error('midtrans_client_key') is-invalid @enderror" value="{{ old('midtrans_client_key', $setting->midtrans_client_key) }}" placeholder="SB-Mid-client-..." autocomplete="off">
                                @error('midtrans_client_key')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="midtrans_server_key" class="form-label fw-semibold">Server Key</label>
                                <input type="password" id="midtrans_server_key" name="midtrans_server_key" class="form-control @error('midtrans_server_key') is-invalid @enderror" placeholder="{{ $setting->hasServerKey() ? 'Kosongkan untuk mempertahankan kunci tersimpan' : 'SB-Mid-server-...' }}" autocomplete="new-password">
                                <div class="form-text d-flex justify-content-between gap-2">
                                    <span>Kunci hanya digunakan di server dan tidak ditampilkan kembali.</span>
                                    @if ($setting->hasServerKey())
                                    <span class="badge bg-light-success text-success">Tersimpan</span>
                                    @endif
                                </div>
                                @error('midtrans_server_key')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-qr-code me-2"></i> QRIS Manual</h6>
                            <small class="text-body-secondary">Pelanggan memindai QRIS dan mengunggah bukti pembayaran.</small>
                        </div>
                        <span class="badge {{ $setting->qris_enabled ? 'bg-success' : 'bg-secondary' }}">
                            {{ $setting->qris_enabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="qris_enabled" name="qris_enabled" value="1" data-toggle-section="qris-fields" @checked(old('qris_enabled', $setting->qris_enabled))>
                            <label class="form-check-label fw-semibold" for="qris_enabled">Aktifkan pembayaran QRIS manual</label>
                        </div>
                        <div id="qris-fields" class="row g-3 {{ $setting->qris_enabled ? '' : 'd-none' }}">
                            <div class="col-12 col-md-6">
                                <label for="qris_merchant_name" class="form-label fw-semibold">Nama Merchant</label>
                                <input type="text" id="qris_merchant_name" name="qris_merchant_name" class="form-control @error('qris_merchant_name') is-invalid @enderror" value="{{ old('qris_merchant_name', $setting->qris_merchant_name) }}" placeholder="Sagita Wedding" autocomplete="off">
                                @error('qris_merchant_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="qris_image" class="form-label fw-semibold">Gambar Kode QRIS</label>
                                <input type="file" id="qris_image" name="qris_image" class="form-control @error('qris_image') is-invalid @enderror" accept="image/png,image/jpeg,image/webp">
                                <div class="form-text">Format PNG, JPG, atau WEBP maksimal 3 MB.</div>
                                @error('qris_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            @if ($setting->qrisImageUrl())
                            <div class="col-12">
                                <div class="d-flex align-items-start gap-3 flex-wrap">
                                    <img src="{{ $setting->qrisImageUrl() }}" alt="Kode QRIS" class="border rounded p-1 bg-white" style="max-width: 180px; max-height: 180px; object-fit: contain;">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" id="remove_qris_image" name="remove_qris_image" value="1" @checked(old('remove_qris_image'))>
                                        <label class="form-check-label" for="remove_qris_image">Hapus gambar QRIS</label>
                                    </div>
                                </div>
                            </div>
                            @endif
                            <div class="col-12">
                                <label for="qris_instructions" class="form-label fw-semibold">Instruksi Pembayaran</label>
                                <textarea id="qris_instructions" name="qris_instructions" rows="3" class="form-control @error('qris_instructions') is-invalid @enderror" placeholder="Scan QRIS, lalu unggah bukti pembayaran pada halaman pesanan.">{{ old('qris_instructions', $setting->qris_instructions) }}</textarea>
                                @error('qris_instructions')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="mb-0 fw-semibold"><i class="bi bi-bank me-2"></i> Transfer Manual</h6>
                            <small class="text-body-secondary">Pelanggan transfer ke rekening berikut, lalu admin memverifikasi bukti.</small>
                        </div>
                        <span class="badge {{ $setting->transfer_enabled ? 'bg-success' : 'bg-secondary' }}">
                            {{ $setting->transfer_enabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="transfer_enabled" name="transfer_enabled" value="1" data-toggle-section="transfer-fields" @checked(old('transfer_enabled', $setting->transfer_enabled))>
                            <label class="form-check-label fw-semibold" for="transfer_enabled">Aktifkan transfer manual</label>
                        </div>
                        <div id="transfer-fields" class="row g-3 {{ $setting->transfer_enabled ? '' : 'd-none' }}">
                            <div class="col-12 col-md-6">
                                <label for="transfer_bank_name" class="form-label fw-semibold">Nama Bank</label>
                                <input type="text" id="transfer_bank_name" name="transfer_bank_name" class="form-control @error('transfer_bank_name') is-invalid @enderror" value="{{ old('transfer_bank_name', $setting->transfer_bank_name) }}" placeholder="BCA" autocomplete="off">
                                @error('transfer_bank_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="transfer_account_number" class="form-label fw-semibold">Nomor Rekening</label>
                                <input type="text" id="transfer_account_number" name="transfer_account_number" class="form-control @error('transfer_account_number') is-invalid @enderror" value="{{ old('transfer_account_number', $setting->transfer_account_number) }}" placeholder="1234567890" autocomplete="off">
                                @error('transfer_account_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="transfer_account_holder" class="form-label fw-semibold">Atas Nama</label>
                                <input type="text" id="transfer_account_holder" name="transfer_account_holder" class="form-control @error('transfer_account_holder') is-invalid @enderror" value="{{ old('transfer_account_holder', $setting->transfer_account_holder) }}" placeholder="Sagita Wedding" autocomplete="off">
                                @error('transfer_account_holder')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="transfer_admin_whatsapp" class="form-label fw-semibold">WhatsApp Admin</label>
                                <input type="text" id="transfer_admin_whatsapp" name="transfer_admin_whatsapp" class="form-control @error('transfer_admin_whatsapp') is-invalid @enderror" value="{{ old('transfer_admin_whatsapp', $setting->transfer_admin_whatsapp) }}" placeholder="6281380760095" autocomplete="off">
                                @error('transfer_admin_whatsapp')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="transfer_instructions" class="form-label fw-semibold">Instruksi Transfer</label>
                                <textarea id="transfer_instructions" name="transfer_instructions" rows="3" class="form-control @error('transfer_instructions') is-invalid @enderror" placeholder="Transfer sesuai nominal pada halaman pesanan, lalu unggah bukti.">{{ old('transfer_instructions', $setting->transfer_instructions) }}</textarea>
                                @error('transfer_instructions')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-sliders me-2"></i> Pengaturan Umum Pembayaran</h6>
                        <small class="text-body-secondary">Berlaku untuk seluruh metode pembayaran manual.</small>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="payment_expiry_minutes" class="form-label fw-semibold">Batas Waktu Pembayaran (menit)</label>
                                <input type="number" id="payment_expiry_minutes" name="payment_expiry_minutes" class="form-control @error('payment_expiry_minutes') is-invalid @enderror" value="{{ old('payment_expiry_minutes', $setting->payment_expiry_minutes) }}" min="5" max="10080">
                                @error('payment_expiry_minutes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="proof_max_kb" class="form-label fw-semibold">Ukuran Maksimal Bukti (KB)</label>
                                <input type="number" id="proof_max_kb" name="proof_max_kb" class="form-control @error('proof_max_kb') is-invalid @enderror" value="{{ old('proof_max_kb', $setting->proof_max_kb) }}" min="512" max="10240">
                                @error('proof_max_kb')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-save me-2"></i> Simpan Pengaturan</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled small mb-4">
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-body-secondary">Midtrans</span>
                            <span class="fw-semibold">{{ $setting->midtrans_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-body-secondary">QRIS Manual</span>
                            <span class="fw-semibold">{{ $setting->qris_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                        </li>
                    <li class="d-flex justify-content-between py-1">
                        <span class="text-body-secondary">Transfer Manual</span>
                        <span class="fw-semibold">{{ $setting->transfer_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <span class="text-body-secondary">Rata‑rata Lunas</span>
                        <span class="fw-semibold text-body-secondary">Belum dihitung</span>
                    </li>
                </ul>
                    @can('system-setting.update')
                    <button type="submit" form="system-setting-form" class="btn btn-primary w-100">
                        <i class="bi bi-check2-circle me-2"></i> Simpan Perubahan
                    </button>
                    @endcan
                    <a href="{{ route('analytics.payments.index') }}" class="btn btn-light border w-100 mt-2">
                        <i class="bi bi-bar-chart-line me-2"></i> Lihat Analytics Pembayaran
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle me-2"></i> Catatan Keamanan</h6>
                </div>
                <div class="card-body small text-body-secondary">
                    <p class="mb-2">Server Key Midtrans hanya disimpan di sisi server dan tidak pernah dikirim kembali ke browser.</p>
                    <p class="mb-0">Kosongkan kolom kunci saat menyimpan jika tidak ingin mengganti nilai yang sudah ada.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('after-script')
<script>
    document.querySelectorAll('[data-toggle-section]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const section = document.getElementById(toggle.dataset.toggleSection);
            if (section) {
                section.classList.toggle('d-none', !toggle.checked);
            }
        });
    });
</script>
@endpush
