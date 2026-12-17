@extends('customer.layouts.master')

@section('title', 'Beranda - Quin Salon')

@section('content')
@php
    $featuredItems = collect($featuredItems ?? []);
    $featuredBundles = collect($featuredBundles ?? []);

    $itemsPreview = $featuredItems->take(6);
    $previewBundles = $featuredBundles->take(3);

    $totalItems = $featuredItems->count();
    $totalBundles = $featuredBundles->count();

    $totalVariants = $featuredItems->sum(function ($item) {
        return $item->itemVariants ? $item->itemVariants->where('is_active', true)->count() : 0;
    });

    $heroItem = $itemsPreview->first();

    $heroImage = $heroItem
        ? $heroItem->image_url
        : \App\Support\ItemImage::url(null);
    $heroImageSrcset = $heroItem
        ? $heroItem->image_srcset
        : \App\Support\ItemImage::srcset(null);
    $heroImageDimensions = $heroItem
        ? $heroItem->image_dimensions
        : \App\Support\ItemImage::dimensions(null);

    $whatsappUrl = optional($contact ?? null)->whatsapp_url;
    $whatsappNumber = optional($contact ?? null)->whatsapp_number;

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $safeImage = fn ($image) => \App\Support\ItemImage::url($image);
@endphp

@push('preloads')
    <link rel="preload" as="image" href="{{ $heroImage }}" @if($heroImageSrcset) imagesrcset="{{ $heroImageSrcset }}" imagesizes="(max-width: 991px) 92vw, 40vw" @endif fetchpriority="high">
@endpush

<section class="container-fluid customer-hero-home position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div>
                    <span class="badge badge-glass rounded-pill px-3 py-2 mb-4">
                        <span class="qs-live-dot me-2" aria-hidden="true"></span>
                        Persewaan pakaian & jasa rias di Jombang
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Penampilan terbaik untuk momen yang berarti.
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Pilih pakaian adat dan karnaval, aksesoris, serta jasa rias dalam satu tempat.
                        Jika belum yakin, sistem rekomendasi membantu menemukan paket yang sesuai.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="{{ route('recommendation.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            Temukan Paket
                            <i class="fa fa-arrow-right ms-2" aria-hidden="true"></i>
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            Lihat Katalog
                        </a>
                    </div>

                    <div class="qs-hero-proof qs-stagger" aria-label="Ringkasan layanan">
                        <div>
                            <strong><span data-count-to="{{ max($totalItems, 0) }}">0</span>+</strong>
                            <span>Koleksi aktif</span>
                        </div>

                        <div>
                            <strong><span data-count-to="{{ max($totalBundles, 0) }}">0</span>+</strong>
                            <span>Paket tersedia</span>
                        </div>

                        <div>
                            <strong>5 kriteria</strong>
                            <span>Rekomendasi terarah</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="qs-hero-showcase">
                    <div class="qs-hero-image">
                        <img
                            src="{{ $heroImage }}"
                            @if($heroImageSrcset) srcset="{{ $heroImageSrcset }}" sizes="(max-width: 991px) 92vw, 40vw" @endif
                            width="{{ $heroImageDimensions['width'] }}"
                            height="{{ $heroImageDimensions['height'] }}"
                            alt="{{ $heroItem->name ?? 'Koleksi Quin Salon' }}"
                            loading="eager"
                            fetchpriority="high"
                            onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                        >
                        <span class="qs-hero-image-label">
                            <i class="fa fa-sparkles me-2" aria-hidden="true"></i>Koleksi pilihan
                        </span>
                    </div>

                    <div class="qs-hero-product">
                        <div>
                            <small>{{ $heroItem->category->cat_name ?? 'Koleksi Quin Salon' }}</small>
                            <h2>{{ $heroItem->name ?? 'Temukan gaya untuk acara Anda' }}</h2>
                        </div>

                        <div class="qs-hero-product-price">
                            <small>Mulai dari</small>
                            <strong>{{ $heroItem ? $formatPrice($heroItem->price) : 'Lihat katalog' }}</strong>
                        </div>

                        @if($heroItem)
                            <a href="{{ route('catalog.show', $heroItem->id) }}" aria-label="Lihat detail {{ $heroItem->name }}">
                                <i class="fa fa-arrow-up-right-from-square" aria-hidden="true"></i>
                            </a>
                        @else
                            <a href="{{ route('catalog') }}" aria-label="Lihat katalog">
                                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>

                    <div class="qs-hero-note">
                        <span><i class="fa fa-circle-check" aria-hidden="true"></i></span>
                        <div>
                            <strong>Data selalu terhubung</strong>
                            <small>Harga dan ketersediaan mengikuti data admin.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container-fluid py-5 section-cream">
    <div class="container">
        <div class="row g-4 qs-stagger">
            <div class="col-md-6 col-xl-3">
                <a href="{{ route('catalog') }}" class="text-decoration-none">
                    <div class="card card-soft rounded-brand border-0 h-100 qs-hover-lift">
                        <div class="card-body p-4">
                            <div class="btn btn-icon-soft rounded-circle mb-4">
                                <i class="fa fa-shirt"></i>
                            </div>

                    <h3 class="h5 fw-bold text-brand-dark mb-2">Pakaian</h3>

                            <p class="text-soft small mb-4">
                                Pilihan pakaian adat dan karnaval untuk wisuda,
                                lamaran, pernikahan, pesta, dan pertunjukan.
                            </p>

                            <span class="text-brand fw-bold small">
                                Buka katalog <i class="fa fa-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-xl-3">
                <a href="{{ route('accessories.index') }}" class="text-decoration-none">
                    <div class="card card-soft rounded-brand border-0 h-100 qs-hover-lift">
                        <div class="card-body p-4">
                            <div class="btn btn-icon-soft rounded-circle mb-4">
                                <i class="fa fa-crown"></i>
                            </div>

                    <h3 class="h5 fw-bold text-brand-dark mb-2">Aksesoris</h3>

                            <p class="text-soft small mb-4">
                                Lengkapi tampilan dengan aksesoris pendukung agar hasil lebih serasi.
                            </p>

                            <span class="text-brand fw-bold small">
                                Lihat aksesoris <i class="fa fa-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-xl-3">
                <a href="{{ route('rias.index') }}" class="text-decoration-none">
                    <div class="card card-soft rounded-brand border-0 h-100 qs-hover-lift">
                        <div class="card-body p-4">
                            <div class="btn btn-icon-soft rounded-circle mb-4">
                                <i class="fa fa-wand-magic-sparkles"></i>
                            </div>

                    <h3 class="h5 fw-bold text-brand-dark mb-2">Jasa Rias</h3>

                            <p class="text-soft small mb-4">
                                Layanan rias untuk membantu pelanggan tampil lebih rapi dan percaya diri.
                            </p>

                            <span class="text-brand fw-bold small">
                                Pilih jasa rias <i class="fa fa-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-xl-3">
                <a href="{{ route('recommendation.index') }}" class="text-decoration-none">
                    <div class="card card-soft rounded-brand border-0 h-100 qs-hover-lift">
                        <div class="card-body p-4">
                            <div class="btn btn-icon-soft rounded-circle mb-4">
                                <i class="fa fa-gift"></i>
                            </div>

                    <h3 class="h5 fw-bold text-brand-dark mb-2">Rekomendasi</h3>

                            <p class="text-soft small mb-4">
                                Cari paket yang sesuai acara, adat, gender, kebutuhan rias, dan budget.
                            </p>

                            <span class="text-brand fw-bold small">
                                Coba rekomendasi <i class="fa fa-arrow-right ms-1"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="container-fluid py-5 bg-cream">
    <div class="container py-lg-4">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-6">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Tentang Quin Salon
                        </span>

                        <h2 class="fw-bold text-brand-dark mb-3">
                            Solusi Penampilan Adat yang Lebih Praktis dan Elegan
                        </h2>

                        <p class="text-soft lh-comfy mb-4">
                            Quin Salon membantu pelanggan menemukan tampilan terbaik melalui koleksi pakaian,
                            aksesoris, jasa rias, dan paket rekomendasi. Semua layanan disusun agar proses memilih,
                            memesan, dan mengecek status pesanan terasa lebih mudah.
                        </p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <div class="d-flex gap-3 align-items-start">
                                        <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                            <i class="fa fa-location-dot"></i>
                                        </span>

                                        <div>
                                            <h3 class="h6 fw-bold text-brand-dark mb-1">Lokasi</h3>
                                            <p class="text-soft small mb-0">Jombang, Jawa Timur</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <div class="d-flex gap-3 align-items-start">
                                        <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                            <i class="fa fa-layer-group"></i>
                                        </span>

                                        <div>
                                            <h3 class="h6 fw-bold text-brand-dark mb-1">Layanan</h3>
                                            <p class="text-soft small mb-0">Pakaian, aksesoris, rias, dan paket</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info text-brand mt-1"></i>
                                <div class="small text-soft">
                                    Gunakan fitur rekomendasi jika pelanggan belum tahu kombinasi baju, aksesoris,
                                    dan rias yang paling sesuai.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Alur Pemesanan
                        </span>

                        <h2 class="fw-bold text-brand-dark mb-4">
                            Proses Lebih Ringkas untuk Pelanggan
                        </h2>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">01</span>
                            <div>
                                <h3 class="h6 fw-bold text-brand-dark mb-1">Pilih Kebutuhan</h3>
                                <p class="text-soft mb-0">
                                    Buka katalog pakaian, aksesoris, jasa rias, atau gunakan rekomendasi paket.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">02</span>
                            <div>
                                <h3 class="h6 fw-bold text-brand-dark mb-1">Lihat Detail</h3>
                                <p class="text-soft mb-0">
                                    Periksa deskripsi, harga, kategori, varian, dan informasi produk.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">03</span>
                            <div>
                                <h3 class="h6 fw-bold text-brand-dark mb-1">Masukkan Keranjang</h3>
                                <p class="text-soft mb-0">
                                    Pilih item yang dibutuhkan, lalu lanjutkan ke halaman keranjang.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">04</span>
                            <div>
                                <h3 class="h6 fw-bold text-brand-dark mb-1">Checkout dan Cek Status</h3>
                                <p class="text-soft mb-0">
                                    Isi data pemesanan, lakukan pembayaran, lalu cek status pesanan secara online.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('cart.index') }}" class="btn btn-brand rounded-pill px-4">
                                <i class="fa fa-cart-shopping me-2"></i>Keranjang
                            </a>

                            <a href="{{ route('order.track.index') }}" class="btn btn-brand-outline rounded-pill px-4">
                                <i class="fa fa-magnifying-glass me-2"></i>Cek Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="koleksi-unggulan" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        <div class="row g-4 align-items-end mb-4 qs-reveal">
            <div class="col-lg-8">
                <span class="section-eyebrow d-inline-block mb-2">
                    Koleksi Unggulan
                </span>

                <h2 class="section-title fw-bold mb-2">
                    Preview Pakaian Quin Salon
                </h2>

                <p class="text-soft mb-0 max-w-760">
                    Beberapa koleksi aktif ditampilkan sebagai gambaran awal sebelum pelanggan membuka katalog lengkap.
                </p>
            </div>

            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill px-4 py-3">
                    Lihat Semua Katalog
                    <i class="fa fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>

        @if($itemsPreview->count())
            <div class="row g-4 qs-stagger">
                @foreach($itemsPreview as $item)
                    @php
                        $activeVariants = $item->itemVariants ? $item->itemVariants->where('is_active', true) : collect();
                        $availableStock = $activeVariants->sum('available_stock');
                        $itemImage = $safeImage($item->img);
                        $itemImageSrcset = $item->image_srcset;
                        $itemImageDimensions = $item->image_dimensions;
                    @endphp

                    <div class="col-md-6 col-xl-4">
                        <div class="card catalog-card border-0 rounded-brand h-100 overflow-hidden qs-hover-lift">
                            <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                                <img src="{{ $itemImage }}"
                                     @if($itemImageSrcset) srcset="{{ $itemImageSrcset }}" sizes="(max-width: 767px) 92vw, (max-width: 1199px) 46vw, 31vw" @endif
                                     width="{{ $itemImageDimensions['width'] }}"
                                     height="{{ $itemImageDimensions['height'] }}"
                                     class="w-100 h-100 object-fit-cover"
                                     alt="{{ $item->name }}"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                            </div>

                            <div class="card-body p-4">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="catalog-chip">
                                        <i class="fa fa-tag me-1"></i>{{ $item->category->cat_name ?? 'Pakaian' }}
                                    </span>

                                    @if($item->gender)
                                        <span class="catalog-chip catalog-chip-primary">
                                            <i class="fa fa-user me-1"></i>{{ $item->gender }}
                                        </span>
                                    @endif

                                    @if($availableStock > 0)
                                        <span class="catalog-chip catalog-chip-success">
                                            <i class="fa fa-check me-1"></i>Tersedia
                                        </span>
                                    @else
                                        <span class="catalog-chip catalog-chip-warning">
                                            <i class="fa fa-clock me-1"></i>Cek Stok
                                        </span>
                                    @endif
                                </div>

                                <h3 class="h5 catalog-title-compact fw-bold mb-2">
                                    {{ $item->name }}
                                </h3>

                                <p class="catalog-desc-compact text-soft small mb-4">
                                    {{ \Illuminate\Support\Str::limit($item->description, 110) }}
                                </p>

                                <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-end gap-3">
                                        <div>
                                            <small class="text-soft d-block mb-1">Harga sewa per 3 hari</small>
                                            <div class="price-text">
                                                {{ $formatPrice($item->price) }}
                                            </div>
                                        </div>

                                        <div class="text-end">
                                            <small class="text-soft d-block mb-1">Stok</small>
                                            <strong class="text-brand-dark">
                                                {{ $availableStock > 0 ? $availableStock : '-' }}
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <a href="{{ route('catalog.show', $item->id) }}" class="btn btn-brand rounded-pill flex-fill">
                                        Detail
                                    </a>

                                    <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill px-3" title="Buka katalog" aria-label="Buka katalog">
                                        <i class="fa fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                <div class="card-body text-center p-5">
                    <div class="empty-icon mb-3">
                        <i class="fa fa-shirt"></i>
                    </div>

                    <h3 class="h4 fw-bold text-brand-dark mb-2">Koleksi belum tersedia</h3>

                    <p class="text-soft mb-0">
                        Silakan tambahkan data pakaian aktif melalui halaman admin.
                    </p>
                </div>
            </div>
        @endif
    </div>
</section>

<section class="container-fluid py-5 section-dark">
    <div class="container py-lg-4">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="card bg-transparent border border-secondary rounded-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge badge-glass rounded-pill px-3 py-2 mb-3">
                                Rekomendasi Paket
                            </span>

                            <h2 class="fw-bold text-white mb-3">
                                Bingung Menentukan Kombinasi yang Serasi?
                            </h2>

                            <p class="text-white-muted lh-comfy mb-4">
                                Gunakan fitur rekomendasi untuk membantu memilih kombinasi pakaian,
                                aksesoris, dan jasa rias sesuai acara, kategori adat, gender, kebutuhan rias, dan budget.
                            </p>

                            <div class="row g-3 mb-4">
                                <div class="col-6">
                                    <div class="qs-glass rounded-brand p-3">
                                        <h3 class="h4 fw-bold text-white mb-1">
                                            <span data-count-to="{{ max($totalBundles, 0) }}">0</span>+
                                        </h3>
                                        <small class="text-white-muted">Paket aktif</small>
                                    </div>
                                </div>

                                <div class="col-6">
                                    <div class="qs-glass rounded-brand p-3">
                                        <h3 class="h4 fw-bold text-white mb-1">
                                            <span data-count-to="5">0</span>
                                        </h3>
                                        <small class="text-white-muted">Kriteria pilihan</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-cream rounded-pill px-4 py-3 align-self-start">
                            <i class="fa fa-gift me-2"></i>Coba Rekomendasi
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 rounded-brand shadow-brand-lg h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Paket Pilihan
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-0">
                                    Preview Paket Quin Salon
                                </h3>
                            </div>

                            <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 align-self-start">
                                Lihat Rekomendasi
                            </a>
                        </div>

                        @forelse($previewBundles as $bundle)
                            @php
                                $bundleItemsCount = $bundle->bundleItems ? $bundle->bundleItems->count() : 0;
                                $bundlePrice = $bundle->price ?? 0;
                            @endphp

                            <div class="bundle-item-box mb-3">
                                <div class="d-flex flex-column flex-md-row gap-3 justify-content-between align-items-md-center">
                                    <div>
                                        <h4 class="h5 fw-bold text-brand-dark mb-2">
                                            {{ $bundle->bundle_name }}
                                        </h4>

                                        <p class="text-soft small mb-3">
                                            {{ \Illuminate\Support\Str::limit($bundle->description, 100) }}
                                        </p>

                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                                <i class="fa fa-box me-1 text-brand"></i>{{ $bundleItemsCount }} Item
                                            </span>

                                            @if($bundle->jenis_acara)
                                                <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                                    <i class="fa fa-calendar-check me-1 text-brand"></i>{{ $bundle->jenis_acara }}
                                                </span>
                                            @endif

                                            @if($bundle->gender)
                                                <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                                    <i class="fa fa-user me-1 text-brand"></i>{{ $bundle->gender }}
                                                </span>
                                            @endif

                                            <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                                <i class="fa fa-tag me-1 text-brand"></i>{{ $formatPrice($bundlePrice) }}
                                            </span>
                                        </div>
                                    </div>

                                    <a href="{{ route('bundle.show', $bundle->id) }}" class="btn btn-brand rounded-pill px-4 flex-shrink-0">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="card border-0 bg-cream-soft rounded-brand">
                                <div class="card-body text-center p-5">
                                    <div class="empty-icon mb-3">
                                        <i class="fa fa-gift"></i>
                                    </div>

                                    <h3 class="h4 fw-bold text-brand-dark mb-2">
                                        Paket belum tersedia
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Silakan tambahkan paket aktif melalui halaman admin.
                                    </p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container-fluid py-5 bg-cream">
    <div class="container py-lg-4">
        <div class="text-center mb-5 qs-section-heading qs-reveal">
            <span class="section-eyebrow d-inline-block mb-2">
                Kenapa Quin Salon?
            </span>

            <h2 class="section-title fw-bold mx-auto mb-3">
                Website Dibuat untuk Pengalaman Pelanggan yang Lebih Mudah
            </h2>

            <p class="text-soft mx-auto max-w-760 mb-0">
                Halaman utama diarahkan agar pelanggan cepat memahami layanan, mudah memilih kategori,
                dan langsung menuju alur pemesanan.
            </p>
        </div>

        <div class="row g-4 qs-stagger">
            <div class="col-md-6 col-lg-3">
                <div class="card card-soft border-0 rounded-brand h-100 qs-hover-lift">
                    <div class="card-body p-4">
                        <span class="btn btn-icon-soft rounded-circle mb-4">
                            <i class="fa fa-bolt"></i>
                        </span>

                        <h3 class="h5 fw-bold text-brand-dark mb-2">Cepat Dipahami</h3>

                        <p class="text-soft small mb-0">
                            Navigasi lebih ringkas sehingga pelanggan mudah menemukan layanan utama.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-soft border-0 rounded-brand h-100 qs-hover-lift">
                    <div class="card-body p-4">
                        <span class="btn btn-icon-soft rounded-circle mb-4">
                            <i class="fa fa-mobile-screen"></i>
                        </span>

                        <h3 class="h5 fw-bold text-brand-dark mb-2">Mobile Friendly</h3>

                        <p class="text-soft small mb-0">
                            Tampilan nyaman digunakan di layar ponsel dengan tombol aksi yang jelas.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-soft border-0 rounded-brand h-100 qs-hover-lift">
                    <div class="card-body p-4">
                        <span class="btn btn-icon-soft rounded-circle mb-4">
                            <i class="fa fa-wand-magic-sparkles"></i>
                        </span>

                        <h3 class="h5 fw-bold text-brand-dark mb-2">Efek Modern</h3>

                        <p class="text-soft small mb-0">
                            Animasi ringan, hover card, counter, dan reveal membuat UI terasa lebih hidup.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-soft border-0 rounded-brand h-100 qs-hover-lift">
                    <div class="card-body p-4">
                        <span class="btn btn-icon-soft rounded-circle mb-4">
                            <i class="fa fa-palette"></i>
                        </span>

                        <h3 class="h5 fw-bold text-brand-dark mb-2">Mudah Diubah</h3>

                        <p class="text-soft small mb-0">
                            Warna dan styling mengikuti fondasi global, jadi halaman lain mudah direvisi.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
                <div class="qs-reveal">
                    <span class="section-eyebrow d-inline-block mb-2">
                        Pertanyaan Umum
                    </span>

                    <h2 class="section-title fw-bold mb-3">
                        Informasi Cepat Sebelum Memesan
                    </h2>

                    <p class="text-soft lh-comfy mb-4">
                        Bagian ini membantu pelanggan memahami alur website tanpa harus bertanya terlebih dahulu.
                    </p>

                    <a href="{{ route('order.track.index') }}" class="btn btn-brand-outline rounded-pill px-4">
                        <i class="fa fa-magnifying-glass me-2"></i>Cek Pesanan
                    </a>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="accordion qs-reveal" id="homeFaqAccordion">
                    <div class="accordion-item border-0 shadow-brand rounded-brand overflow-hidden mb-3">
                        <h2 class="accordion-header" id="faqOneHeading">
                            <button class="accordion-button fw-bold text-brand-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="true" aria-controls="faqOne">
                                Bagaimana cara memilih paket yang sesuai?
                            </button>
                        </h2>
                        <div id="faqOne" class="accordion-collapse collapse show" aria-labelledby="faqOneHeading" data-bs-parent="#homeFaqAccordion">
                            <div class="accordion-body text-soft">
                                Pelanggan bisa menggunakan halaman rekomendasi untuk memilih berdasarkan acara, adat,
                                gender, kebutuhan rias, dan budget.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-0 shadow-brand rounded-brand overflow-hidden mb-3">
                        <h2 class="accordion-header" id="faqTwoHeading">
                            <button class="accordion-button collapsed fw-bold text-brand-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
                                Apakah bisa memilih item satu per satu?
                            </button>
                        </h2>
                        <div id="faqTwo" class="accordion-collapse collapse" aria-labelledby="faqTwoHeading" data-bs-parent="#homeFaqAccordion">
                            <div class="accordion-body text-soft">
                                Bisa. Pelanggan dapat membuka katalog pakaian, aksesoris, dan jasa rias secara terpisah,
                                lalu memasukkan item yang dibutuhkan ke keranjang.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-0 shadow-brand rounded-brand overflow-hidden mb-3">
                        <h2 class="accordion-header" id="faqThreeHeading">
                            <button class="accordion-button collapsed fw-bold text-brand-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
                                Bagaimana cara mengecek pesanan?
                            </button>
                        </h2>
                        <div id="faqThree" class="accordion-collapse collapse" aria-labelledby="faqThreeHeading" data-bs-parent="#homeFaqAccordion">
                            <div class="accordion-body text-soft">
                                Setelah checkout, pelanggan dapat membuka halaman cek pesanan untuk melihat informasi
                                dan status pemesanan dengan menggunakan kode order dan nomor whatsapp yang digunakan.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-0 shadow-brand rounded-brand overflow-hidden">
                        <h2 class="accordion-header" id="faqFourHeading">
                            <button class="accordion-button collapsed fw-bold text-brand-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour" aria-expanded="false" aria-controls="faqFour">
                                Apakah bisa menghubungi admin?
                            </button>
                        </h2>
                        <div id="faqFour" class="accordion-collapse collapse" aria-labelledby="faqFourHeading" data-bs-parent="#homeFaqAccordion">
                            <div class="accordion-body text-soft">
                                Bisa. Jika nomor WhatsApp admin sudah diatur di sistem, pelanggan dapat langsung
                                menghubungi admin melalui tombol WhatsApp pada halaman ini.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section class="container-fluid py-5 bg-cream">
    <div class="container">
        <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal">
            <div class="card-body p-4 p-lg-5 text-center bg-white">
                <span class="badge badge-soft-brand rounded-pill px-4 py-2 mb-3">
                    Siap Tampil Lebih Berkesan?
                </span>

                <h2 class="fw-bold text-brand-dark mb-3">
                    Mulai Pilih Tampilan Terbaik untuk Acara Anda
                </h2>

                <p class="text-soft mx-auto mb-4 max-w-760">
                    Jelajahi koleksi pakaian adat dan karnaval, lengkapi dengan aksesoris dan jasa rias,
                    atau gunakan fitur rekomendasi agar pilihan layanan terasa lebih mudah dan terarah.
                </p>

                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill px-4 px-lg-5 py-3">
                        <i class="fa fa-shirt me-2"></i>Buka Katalog
                    </a>

                    <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 px-lg-5 py-3">
                        <i class="fa fa-gift me-2"></i>Coba Rekomendasi
                    </a>

                    @if($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill px-4 px-lg-5 py-3">
                            <i class="fab fa-whatsapp me-2"></i>Chat Admin
                        </a>
                    @else
                        <a href="{{ route('order.track.index') }}" class="btn btn-brand-outline rounded-pill px-4 px-lg-5 py-3">
                            <i class="fa fa-magnifying-glass me-2"></i>Cek Pesanan
                        </a>
                    @endif
                </div>

                {{-- @if($whatsappNumber)
                    <p class="text-soft small mt-3 mb-0">
                        WhatsApp Admin: {{ $whatsappNumber }}
                    </p>
                @endif --}}
            </div>
        </div>
    </div>
</section>
@endsection
