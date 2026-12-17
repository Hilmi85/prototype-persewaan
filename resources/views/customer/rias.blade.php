@extends('customer.layouts.master')

@section('title', 'Jasa Rias - Quin Salon')

@section('content')
@php
    $itemsCollection = isset($items) ? collect(method_exists($items, 'items') ? $items->items() : $items) : collect();
    $displayTotal = isset($items) && method_exists($items, 'total') ? $items->total() : $itemsCollection->count();
    $hasActiveFilter = filled(request('keyword')) || filled(request('sort'));
    $formatPrice = fn ($value) => 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    $safeImage = fn ($image) => \App\Support\ItemImage::url($image);
@endphp

<section class="container-fluid page-header customer-hero py-5 mb-5 position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container py-5 position-relative">
        <div class="row justify-content-center text-center">
            <div class="col-lg-9 qs-reveal">
                <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                    <i class="fa fa-wand-magic-sparkles me-2"></i>Quin Salon • Layanan Rias
                </span>

                <h1 class="display-4 text-white fw-bold mb-3">
                    Layanan Rias untuk Tampilan Lebih Elegan
                </h1>

                <p class="text-white-soft mx-auto mb-4 max-w-760 lh-comfy">
                    Pilih layanan rias untuk acara wisuda, lamaran, pernikahan, karnaval, atau acara adat lainnya.
                </p>

                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="#katalog-rias" class="btn btn-brand rounded-pill px-4 py-3">
                        <i class="fa fa-arrow-down me-2"></i>Lihat Layanan
                    </a>

                    <a href="{{ route('recommendation.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                        <i class="fa fa-gift me-2"></i>Paket Rekomendasi
                    </a>

                    <a href="{{ route('catalog') }}" class="btn btn-cream rounded-pill px-4 py-3">
                        <i class="fa fa-shirt me-2"></i>Pakaian
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="katalog-rias" class="container-fluid py-5 section-cream">
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="fw-bold mb-2">
                    <i class="fa fa-triangle-exclamation me-2"></i>Data belum lengkap
                </div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4 align-items-stretch mb-4">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Katalog Jasa Rias
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-3">
                            Pilih Layanan yang Dibutuhkan
                        </h3>

                        <p class="text-soft lh-comfy mb-4">
                            Layanan rias dapat dipilih langsung dari detail item atau digabungkan melalui paket rekomendasi.
                        </p>

                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                            <h4 class="fw-bold text-brand-dark mb-1">
                                <span data-count-to="{{ max($displayTotal, 0) }}">0</span>+
                            </h4>
                            <small class="text-soft">Layanan rias ditemukan</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <form method="GET" action="{{ route('rias.index') }}">
                            <div class="row g-3 align-items-end">
                                <div class="col-12">
                                    <label class="form-label fw-bold text-brand-dark">Cari layanan rias</label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-white border-cream">
                                            <i class="fa fa-search text-brand"></i>
                                        </span>
                                        <input type="text"
                                               name="keyword"
                                               value="{{ request('keyword') }}"
                                               class="form-control"
                                               placeholder="Contoh: rias pengantin, wisuda, natural...">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Urutkan</label>
                                    <select name="sort" class="form-select rounded-pill">
                                        <option value="">Terbaru</option>
                                        <option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>Harga termurah</option>
                                        <option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>Harga termahal</option>
                                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-brand rounded-pill px-4 flex-fill">
                                            <i class="fa fa-filter me-2"></i>Filter
                                        </button>

                                        <a href="{{ route('rias.index') }}" class="btn btn-brand-outline rounded-pill px-4">
                                            Reset
                                        </a>
                                    </div>
                                </div>

                                @if($hasActiveFilter)
                                    <div class="col-12">
                                        <div class="alert bg-cream-soft border-cream rounded-brand mb-0 small text-soft">
                                            <i class="fa fa-circle-info text-brand me-2"></i>
                                            Filter aktif. Menampilkan {{ $displayTotal }} layanan sesuai pencarian.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-end mb-4 qs-reveal">
            <div class="col-lg-8">
                <span class="section-eyebrow d-inline-block mb-2">
                    Layanan Rias
                </span>
                <h2 class="section-title fw-bold mb-2">
                    Pilih Rias Sesuai Acara
                </h2>
                <p class="text-soft mb-0 max-w-760">
                    Buka detail layanan untuk memilih tanggal rias dan memasukkannya ke keranjang.
                </p>
            </div>

            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                    <i class="fa fa-gift me-2"></i>Coba Paket
                </a>
            </div>
        </div>

        @if($itemsCollection->count())
            <div class="row g-4 qs-stagger">
                @foreach($itemsCollection as $item)
                    @php
                        $activeVariants = $item->itemVariants ? $item->itemVariants->where('is_active', true)->where('available_stock', '>', 0) : collect();
                        $hasVariant = $activeVariants->count() > 0;
                        $itemImageSrcset = $item->image_srcset;
                    @endphp

                    <div class="col-md-6 col-xl-4">
                        <div class="card catalog-card border-0 rounded-brand h-100 overflow-hidden qs-hover-lift">
                            <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                                <img src="{{ $safeImage($item->img) }}"
                                     @if($itemImageSrcset) srcset="{{ $itemImageSrcset }}" sizes="(max-width: 767px) 92vw, (max-width: 1199px) 46vw, 31vw" @endif
                                     class="w-100 h-100 object-fit-cover"
                                     alt="{{ $item->name }}"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                            </div>

                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="catalog-chip">
                                        <i class="fa fa-wand-magic-sparkles me-1"></i>Jasa Rias
                                    </span>

                                    @if($hasVariant)
                                        <span class="catalog-chip catalog-chip-success">
                                            <i class="fa fa-check me-1"></i>{{ $activeVariants->count() }} varian
                                        </span>
                                    @else
                                        <span class="catalog-chip catalog-chip-primary">
                                            <i class="fa fa-calendar-check me-1"></i>Siap dipesan
                                        </span>
                                    @endif
                                </div>

                                <h5 class="catalog-title-compact fw-bold mb-2">
                                    {{ $item->name }}
                                </h5>

                                <p class="catalog-desc-compact text-soft small mb-4">
                                    {{ \Illuminate\Support\Str::limit($item->description ?: 'Belum ada deskripsi layanan rias.', 115) }}
                                </p>

                                <div class="bg-cream-soft border-cream rounded-brand p-3 mt-auto mb-3">
                                    <small class="text-soft d-block mb-1">
                                        Harga layanan
                                        {{ strtolower(\App\Support\MakeupServiceOptions::pricingLabel($item->service_pricing_type)) }}
                                    </small>
                                    <div class="price-text">
                                        {{ $formatPrice($item->price) }}
                                        <span class="fs-6">
                                            {{ \App\Support\MakeupServiceOptions::pricingSuffix($item->service_pricing_type) }}
                                        </span>
                                    </div>
                                    <small class="text-soft d-block mt-2">
                                        {{ $item->service_duration_minutes ?: 90 }} menit ·
                                        kapasitas {{ $item->service_slot_capacity ?: 1 }} orang
                                    </small>
                                </div>

                                <a href="{{ route('catalog.show', $item->id) }}" class="btn btn-brand rounded-pill w-100">
                                    <i class="fa fa-calendar-check me-2"></i>Pilih Jadwal Rias
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if(method_exists($items, 'links') && $items->hasPages())
                <div class="mt-5 d-flex justify-content-center qs-reveal">
                    {{ $items->links() }}
                </div>
            @endif
        @else
            <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                <div class="card-body text-center p-5">
                    <div class="empty-icon mb-3">
                        <i class="fa fa-wand-magic-sparkles"></i>
                    </div>
                    <h4 class="fw-bold text-brand-dark mb-2">Layanan rias tidak ditemukan</h4>
                    <p class="text-soft mb-4">Coba reset filter atau tambahkan layanan rias aktif melalui halaman admin.</p>
                    <a href="{{ route('rias.index') }}" class="btn btn-brand rounded-pill px-4">Reset Layanan</a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
