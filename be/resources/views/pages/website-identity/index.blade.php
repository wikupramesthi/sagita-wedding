@extends('layouts.app')
@section('title', 'Identitas Website')

@section('breadcrumb')
<x-breadcrumb title="Identitas Website" page="Pengaturan Sistem" active="Identitas Website" route="{{ route('website-identity.index') }}" />
@endsection

@section('content')
<section class="section">
    @if (session('success'))
    <div class="alert alert-success alert-dismissible mb-3 mt-3 fade show" role="alert">
        <span class="alert-text text-white">{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif
    @if (session('error'))
    <div class="alert alert-danger alert-dismissible mb-3 mt-3 fade show" role="alert">
        <span class="alert-text text-white">{{ session('error') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    <form id="website-identity-form" action="{{ route('website-identity.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">
            {{-- Left column --}}
            <div class="col-lg-8">
                {{-- General Information --}}
                <div class="card mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>Informasi Umum</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="site_name" class="form-label fw-semibold">Nama Situs <span class="text-danger">*</span></label>
                                <input type="text" name="site_name" id="site_name"
                                    class="form-control @error('site_name') is-invalid @enderror"
                                    value="{{ old('site_name', $identitas->site_name) }}" required>
                                @error('site_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="site_title" class="form-label fw-semibold">Judul Situs <span class="text-danger">*</span></label>
                                <input type="text" name="site_title" id="site_title"
                                    class="form-control @error('site_title') is-invalid @enderror"
                                    value="{{ old('site_title', $identitas->site_title) }}" required>
                                @error('site_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="tagline" class="form-label fw-semibold">Tagline</label>
                                <input type="text" name="tagline" id="tagline"
                                    class="form-control @error('tagline') is-invalid @enderror"
                                    value="{{ old('tagline', $identitas->tagline) }}"
                                    placeholder="Contoh: Wujudkan pernikahan impian Anda">
                                @error('tagline')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="short_description" class="form-label fw-semibold">Deskripsi Singkat</label>
                                <textarea name="short_description" id="short_description" rows="3"
                                    class="form-control @error('short_description') is-invalid @enderror"
                                    placeholder="Deskripsi singkat website...">{{ old('short_description', $identitas->short_description) }}</textarea>
                                @error('short_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Contact & Social Media --}}
                <div class="card mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-telephone text-primary me-2"></i>Kontak &amp; Media Sosial</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" id="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $identitas->email) }}"
                                    placeholder="info@example.com">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-semibold">No. Telepon / WhatsApp</label>
                                <input type="text" name="phone" id="phone"
                                    class="form-control @error('phone') is-invalid @enderror"
                                    value="{{ old('phone', $identitas->phone) }}"
                                    placeholder="+62...">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label fw-semibold">Alamat</label>
                                <textarea name="address" id="address" rows="3"
                                    class="form-control @error('address') is-invalid @enderror"
                                    placeholder="Jalan, kota, kode pos...">{{ old('address', $identitas->address) }}</textarea>
                                @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="facebook_url" class="form-label fw-semibold"><i class="bi bi-facebook text-primary me-1"></i>URL Facebook</label>
                                <input type="url" name="facebook_url" id="facebook_url"
                                    class="form-control @error('facebook_url') is-invalid @enderror"
                                    value="{{ old('facebook_url', $identitas->facebook_url) }}"
                                    placeholder="https://www.facebook.com/...">
                                @error('facebook_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="instagram_url" class="form-label fw-semibold"><i class="bi bi-instagram text-danger me-1"></i>URL Instagram</label>
                                <input type="url" name="instagram_url" id="instagram_url"
                                    class="form-control @error('instagram_url') is-invalid @enderror"
                                    value="{{ old('instagram_url', $identitas->instagram_url) }}"
                                    placeholder="https://www.instagram.com/...">
                                @error('instagram_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="youtube_url" class="form-label fw-semibold"><i class="bi bi-youtube text-danger me-1"></i>URL YouTube</label>
                                <input type="url" name="youtube_url" id="youtube_url"
                                    class="form-control @error('youtube_url') is-invalid @enderror"
                                    value="{{ old('youtube_url', $identitas->youtube_url) }}"
                                    placeholder="https://youtube.com/...">
                                @error('youtube_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="tiktok_url" class="form-label fw-semibold"><i class="bi bi-tiktok me-1"></i>URL TikTok</label>
                                <input type="url" name="tiktok_url" id="tiktok_url"
                                    class="form-control @error('tiktok_url') is-invalid @enderror"
                                    value="{{ old('tiktok_url', $identitas->tiktok_url) }}"
                                    placeholder="https://www.tiktok.com/...">
                                @error('tiktok_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEO & Meta --}}
                <div class="card mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-search text-primary me-2"></i>SEO &amp; Meta</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="meta_title" class="form-label fw-semibold">Judul Meta</label>
                                <input type="text" name="meta_title" id="meta_title"
                                    class="form-control @error('meta_title') is-invalid @enderror"
                                    value="{{ old('meta_title', $identitas->meta_title) }}"
                                    placeholder="Judul halaman yang tampil di hasil pencarian">
                                @error('meta_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="meta_description" class="form-label fw-semibold">Deskripsi Meta</label>
                                <textarea name="meta_description" id="meta_description" rows="3"
                                    class="form-control @error('meta_description') is-invalid @enderror"
                                    placeholder="Deskripsi singkat untuk mesin pencari...">{{ old('meta_description', $identitas->meta_description) }}</textarea>
                                @error('meta_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="meta_keywords" class="form-label fw-semibold">Kata Kunci Meta</label>
                                <textarea name="meta_keywords" id="meta_keywords" rows="2"
                                    class="form-control @error('meta_keywords') is-invalid @enderror"
                                    placeholder="kata kunci satu, kata kunci dua, kata kunci tiga...">{{ old('meta_keywords', $identitas->meta_keywords) }}</textarea>
                                <div class="form-text">Pisahkan kata kunci dengan koma.</div>
                                @error('meta_keywords')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="google_analytics_id" class="form-label fw-semibold">ID Google Analytics / Tag Manager</label>
                                <input type="text" name="google_analytics_id" id="google_analytics_id"
                                    class="form-control @error('google_analytics_id') is-invalid @enderror"
                                    value="{{ old('google_analytics_id', $identitas->google_analytics_id) }}"
                                    placeholder="G-XXXXXXXXXX atau GTM-XXXXXXXX">
                                @error('google_analytics_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="google_site_verification" class="form-label fw-semibold">Verifikasi Situs Google</label>
                                <input type="text" name="google_site_verification" id="google_site_verification"
                                    class="form-control @error('google_site_verification') is-invalid @enderror"
                                    value="{{ old('google_site_verification', $identitas->google_site_verification) }}"
                                    placeholder="Kode verifikasi">
                                @error('google_site_verification')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right column --}}
            <div class="col-lg-4">
                {{-- Branding --}}
                <div class="card mb-4">
                    <div class="card-header py-3">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-palette text-primary me-2"></i>Identitas Visual</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label for="logo" class="form-label fw-semibold">Logo</label>
                            <div class="form-text mt-0 mb-2">PNG transparan, maks. 2MB.</div>
                            @if ($identitas->logoUrl())
                            <div class="d-flex align-items-center gap-2 mb-2 p-2 border rounded bg-light">
                                <img src="{{ $identitas->logoUrl() }}" alt="Pratinjau logo" class="rounded bg-white border" style="height:44px; width:44px; object-fit:contain; padding:4px;">
                                <span class="text-muted small text-truncate flex-grow-1" title="{{ basename($identitas->logo) }}">{{ \Illuminate\Support\Str::limit(basename($identitas->logo), 22) }}</span>
                                <div class="form-check mb-0 flex-shrink-0">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo" value="1" data-label="Logo">
                                    <label class="form-check-label small" for="remove_logo">Hapus</label>
                                </div>
                            </div>
                            @endif
                            <input type="file" name="logo" id="logo"
                                class="form-control @error('logo') is-invalid @enderror" accept=".png,.jpg,.jpeg,.webp">
                            @error('logo')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="favicon" class="form-label fw-semibold">Favicon</label>
                            <div class="form-text mt-0 mb-2">ICO / PNG 32x32, maks. 1MB.</div>
                            @if ($identitas->faviconUrl())
                            <div class="d-flex align-items-center gap-2 mb-2 p-2 border rounded bg-light">
                                <img src="{{ $identitas->faviconUrl() }}" alt="Pratinjau favicon" class="rounded bg-white border" style="height:32px; width:32px; object-fit:contain; padding:2px;">
                                <span class="text-muted small text-truncate flex-grow-1" title="{{ basename($identitas->favicon) }}">{{ \Illuminate\Support\Str::limit(basename($identitas->favicon), 22) }}</span>
                                <div class="form-check mb-0 flex-shrink-0">
                                    <input class="form-check-input" type="checkbox" name="remove_favicon" id="remove_favicon" value="1" data-label="Favicon">
                                    <label class="form-check-label small" for="remove_favicon">Hapus</label>
                                </div>
                            </div>
                            @endif
                            <input type="file" name="favicon" id="favicon"
                                class="form-control @error('favicon') is-invalid @enderror" accept=".ico,.png,.jpg,.jpeg,.webp">
                            @error('favicon')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-0">
                            <label for="og_image" class="form-label fw-semibold">Gambar OG</label>
                            <div class="form-text mt-0 mb-2">1200x630 px, maks. 3MB.</div>
                            @if ($identitas->ogImageUrl())
                            <div class="d-flex align-items-center gap-2 mb-2 p-2 border rounded bg-light">
                                <img src="{{ $identitas->ogImageUrl() }}" alt="Pratinjau gambar OG" class="rounded bg-white border" style="height:44px; width:76px; object-fit:cover;">
                                <span class="text-muted small text-truncate flex-grow-1" title="{{ basename($identitas->og_image) }}">{{ \Illuminate\Support\Str::limit(basename($identitas->og_image), 22) }}</span>
                                <div class="form-check mb-0 flex-shrink-0">
                                    <input class="form-check-input" type="checkbox" name="remove_og_image" id="remove_og_image" value="1" data-label="Gambar OG">
                                    <label class="form-check-label small" for="remove_og_image">Hapus</label>
                                </div>
                            </div>
                            @endif
                            <input type="file" name="og_image" id="og_image"
                                class="form-control @error('og_image') is-invalid @enderror" accept=".png,.jpg,.jpeg,.webp">
                            @error('og_image')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Actions + meta in one white card --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                    <div class="card-body p-3">
                        <div class="d-grid gap-2">
                            @can('website-identity.update')
                            <button type="submit" class="btn btn-primary fw-bold py-2 shadow-sm" style="border-radius:.75rem;">
                                <i class="bi bi-check-lg me-1"></i>Simpan Identitas
                            </button>
                            @endcan
                            <a href="{{ route('website-identity.index') }}" class="btn btn-light border fw-semibold py-2 shadow-sm" style="border-radius:.75rem;">Batal</a>
                        </div>
                        <hr class="my-3">
                        <div class="d-flex justify-content-between align-items-center small px-1 py-1">
                            <span class="text-muted">UUID</span>
                            <span class="text-dark fw-semibold" title="{{ $identitas->uuid }}">{{ \Illuminate\Support\Str::limit($identitas->uuid, 20) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small px-1 py-1">
                            <span class="text-muted">Diperbarui</span>
                            <span class="text-dark fw-semibold">{{ optional($identitas->updated_at)->format('d/m/Y H:i') ?? '-' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Important Information --}}
                <div class="card border-0 shadow-sm mb-4 identity-tip"
                    style="background:linear-gradient(135deg,#403a34 0%,#6c5a4a 100%) !important;background-color:#403a34 !important;border:1px solid rgba(197,169,110,.38) !important;border-radius:1.25rem !important;color:#fff !important;">
                    <div class="identity-tip__glow"></div>
                    <div class="identity-tip__body">
                        <div class="identity-tip__head">
                            <span class="identity-tip__icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m12 3 1.7 4.3L18 9l-4.3 1.7L12 15l-1.7-4.3L6 9l4.3-1.7L12 3Z"></path>
                                    <path d="m19 14 .9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14Z"></path>
                                </svg>
                            </span>
                            <div>
                                <h6 class="mb-0">Informasi Penting</h6>
                                <small>Optimalkan identitas website Anda</small>
                            </div>
                        </div>
                        <ul class="identity-tip__list">
                            <li>
                                <span class="tip-bullet" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="13.5" cy="6.5" r="1.5"></circle>
                                        <circle cx="17.5" cy="10.5" r="1.5"></circle>
                                        <circle cx="8.5" cy="7.5" r="1.5"></circle>
                                        <circle cx="6.5" cy="12.5" r="1.5"></circle>
                                        <path d="M12 3a9 9 0 1 0 0 18h1.5a1.5 1.5 0 0 0 0-3H12a2 2 0 0 1 0-4h3a6 6 0 0 0 0-12h-3Z"></path>
                                    </svg>
                                </span>
                                <div>
                                    <strong>Logo &amp; Favicon</strong>
                                    <span>Ditampilkan di header &amp; frontend. Gunakan PNG transparan 512x512, maks. 2MB.</span>
                                </div>
                            </li>
                            <li>
                                <span class="tip-bullet" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="18" cy="5" r="3"></circle>
                                        <circle cx="6" cy="12" r="3"></circle>
                                        <circle cx="18" cy="19" r="3"></circle>
                                        <path d="m8.6 10.5 6.8-4"></path>
                                        <path d="m8.6 13.5 6.8 4"></path>
                                    </svg>
                                </span>
                                <div>
                                    <strong>Gambar OG</strong>
                                    <span>Pratinjau saat dibagikan ke WhatsApp / Facebook. Ideal 1200x630, maks. 3MB.</span>
                                </div>
                            </li>
                            <li>
                                <span class="tip-bullet" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 3v18h18"></path>
                                        <path d="m7 16 4-5 3 3 5-7"></path>
                                        <path d="M16 7h3v3"></path>
                                    </svg>
                                </span>
                                <div>
                                    <strong>ID Analytics / Tag Manager</strong>
                                    <span>Format <code>G-XXXXXXXXXX</code> (GA4) atau <code>GTM-XXXXXXXX</code> (Tag Manager).</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
</section>

<script>
    document.getElementById('website-identity-form').addEventListener('submit', function (event) {
        const checked = Array.from(this.querySelectorAll('input[name^="remove_"]:checked'));
        if (!checked.length) {
            return;
        }

        event.preventDefault();
        const form = this;
        const names = checked.map(function (input) {
            return input.dataset.label || input.name;
        });

        sagitaConfirm({
            title: 'Konfirmasi Penghapusan',
            message: names.join(', ') + ' akan dihapus permanen dan tidak dapat dikembalikan.',
            name: names.join(', '),
            confirmText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
@endsection
