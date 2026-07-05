@extends('customer.layouts.master')

@section('title', ($bundle->bundle_name ?? 'Detail Paket') . ' - Quin Salon')

@section('content')
@php
    $bundleItems = collect($bundle->bundleItems ?? []);

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $firstBundleItem = $bundleItems->first();
    $firstItem = $firstBundleItem ? $firstBundleItem->item : null;

    $heroImage = $firstItem && $firstItem->img
        ? asset('img_item_upload/' . $firstItem->img)
        : asset('img_item_upload/default.jpg');

    $totalItems = $bundleItems->count();

    $availableItems = $bundleItems->filter(function ($bundleItem) {
        $item = $bundleItem->item ?? null;

        if (!$item) {
            return false;
        }

        if ($item->item_type === 'jasa_rias') {
            return true;
        }

        if (!$item->itemVariants) {
            return false;
        }

        return $item->itemVariants
            ->where('is_active', true)
            ->where('available_stock', '>', 0)
            ->count() > 0;
    })->count();

    $requiredItems = $bundleItems->where('is_required', true)->count();
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-box-open me-2"></i>Detail Paket Quin Salon
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        {{ $bundle->bundle_name }}
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        {{ $bundle->description ?: 'Paket bundling ini berisi kombinasi layanan Quin Salon yang disiapkan untuk kebutuhan acara pelanggan.' }}
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#bundle-content" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Lihat Isi Paket
                        </a>

                        <a href="{{ route('checkout.bundle.show', $bundle->id) }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-cart-shopping me-2"></i>Lanjut Checkout
                        </a>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-rotate-left me-2"></i>Rekomendasi Lagi
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Total item</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $availableItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Item tersedia</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $requiredItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Item wajib</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal qs-hover-lift">
                    <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                        <img src="{{ $heroImage }}"
                             class="w-100 h-100 object-fit-cover"
                             alt="{{ $bundle->bundle_name }}"
                             onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                    </div>

                    <div class="card-body p-4 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Harga Paket
                        </span>

                        <div class="display-6 fw-bold text-brand mb-3">
                            {{ $formatPrice($bundle->price) }}
                        </div>

                        <p class="text-soft small mb-4">
                            Harga checkout mengikuti data paket. Detail item di bawah digunakan sebagai informasi isi bundle.
                        </p>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('checkout.bundle.show', $bundle->id) }}" class="btn btn-brand rounded-pill px-4">
                                Checkout
                            </a>

                            <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4">
                                Cari Paket Lain
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="bundle-content" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Informasi Paket
                        </span>

                        <h2 class="fw-bold text-brand-dark mb-3">
                            {{ $bundle->bundle_name }}
                        </h2>

                        <p class="text-soft lh-comfy mb-4">
                            {{ $bundle->description ?: 'Paket ini membantu pelanggan memilih kombinasi item dan layanan dengan lebih praktis.' }}
                        </p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Kode Bundle</small>
                                    <strong class="text-brand-dark">{{ $bundle->bundle_code ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Jenis Acara</small>
                                    <strong class="text-brand-dark">{{ $bundle->jenis_acara ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Kategori Adat</small>
                                    <strong class="text-brand-dark">{{ $bundle->kategori_adat ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Gender</small>
                                    <strong class="text-brand-dark">{{ $bundle->gender ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Butuh Rias</small>
                                    <strong class="text-brand-dark">{{ $bundle->butuh_rias ? 'Ya' : 'Tidak' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Budget</small>
                                    <strong class="text-brand-dark">{{ $bundle->budget_category ?? '-' }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info text-brand mt-1"></i>
                                <div class="small text-soft">
                                    Paket ini dapat muncul sebagai hasil rekomendasi apabila input pelanggan cocok dengan rule aktif atau skor bundle terdekat.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Isi Paket
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-2">
                                    Item di Dalam Paket
                                </h3>

                                <p class="text-soft mb-0">
                                    Cek item, kategori, jumlah, varian tersedia, dan status ketersediaannya.
                                </p>
                            </div>

                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                {{ $totalItems }} item
                            </span>
                        </div>

                        @if($bundleItems->count())
                            <div class="row g-3 qs-stagger">
                                @foreach($bundleItems as $bundleItem)
                                    @php
                                        $item = $bundleItem->item;
                                        $availableVariants = $item && $item->itemVariants
                                            ? $item->itemVariants->where('is_active', true)->where('available_stock', '>', 0)->values()
                                            : collect();

                                        $isMakeupService = $item && $item->item_type === 'jasa_rias';
                                        $itemImage = $item && $item->img
                                            ? asset('img_item_upload/' . $item->img)
                                            : asset('img_item_upload/default.jpg');
                                    @endphp

                                    <div class="col-md-6">
                                        <div class="bundle-item-box h-100">
                                            <div class="d-flex gap-3">
                                                <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                    <img src="{{ $itemImage }}"
                                                         alt="{{ $item->name ?? 'Item Paket' }}"
                                                         width="92"
                                                         height="92"
                                                         class="object-fit-cover"
                                                         onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                </div>

                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between gap-2 mb-2">
                                                        <h6 class="fw-bold text-brand-dark mb-0">
                                                            {{ $item->name ?? '-' }}
                                                        </h6>

                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            Qty {{ $bundleItem->quantity ?? 1 }}
                                                        </span>
                                                    </div>

                                                    <p class="text-soft small mb-2">
                                                        {{ $item ? \Illuminate\Support\Str::limit($item->description, 70) : 'Item belum tersedia.' }}
                                                    </p>

                                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            {{ $item && $item->category ? $item->category->cat_name : '-' }}
                                                        </span>

                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            {{ $item ? str_replace('_', ' ', $item->item_type) : '-' }}
                                                        </span>

                                                        @if(!($bundleItem->is_required ?? true))
                                                            <span class="badge bg-secondary rounded-pill">Opsional</span>
                                                        @else
                                                            <span class="badge bg-brand rounded-pill">Wajib</span>
                                                        @endif
                                                    </div>

                                                    @if($isMakeupService)
                                                        <div class="small text-success fw-bold">
                                                            Layanan rias siap dipesan
                                                        </div>
                                                    @elseif($availableVariants->count())
                                                        <div class="small text-soft">
                                                            <strong class="text-brand-dark">{{ $availableVariants->count() }}</strong>
                                                            varian tersedia
                                                        </div>
                                                    @else
                                                        <div class="small text-warning fw-bold">
                                                            Perlu konfirmasi stok
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            @if(!$isMakeupService && $availableVariants->count())
                                                <div class="border-top mt-3 pt-3">
                                                    <small class="text-soft d-block mb-2">Preview varian:</small>

                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($availableVariants->take(3) as $variant)
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                {{ $variant->size ?? '-' }} / {{ $variant->color ?? '-' }} • stok {{ $variant->available_stock }}
                                                            </span>
                                                        @endforeach

                                                        @if($availableVariants->count() > 3)
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                +{{ $availableVariants->count() - 3 }} lainnya
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-warning rounded-brand mb-0">
                                Isi paket belum diatur oleh admin.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg sticky-summary qs-reveal mb-4">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Ringkasan Checkout
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-4">
                            Lanjutkan Pemesanan Paket
                        </h3>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">Total harga paket</small>
                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($bundle->price) }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Total item</span>
                            <strong class="text-brand-dark">{{ $totalItems }}</strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Item tersedia</span>
                            <strong class="text-brand-dark">{{ $availableItems }}</strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Item wajib</span>
                            <strong class="text-brand-dark">{{ $requiredItems }}</strong>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4">
                            <div class="small text-soft">
                                Harga paket mengikuti data bundle. Saat checkout, pelanggan dapat memilih varian item yang dibutuhkan.
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('checkout.bundle.show', $bundle->id) }}" class="btn btn-brand rounded-pill px-4 py-3">
                                <i class="fa fa-cart-shopping me-2"></i>Lanjut Checkout
                            </a>

                            <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                <i class="fa fa-arrow-left me-2"></i>Cari Paket Lain
                            </a>

                            <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                <i class="fa fa-shirt me-2"></i>Lihat Katalog
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Alur Paket</span>

                        <h5 class="fw-bold text-brand-dark mb-3">Cara Paket Ini Diproses</h5>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">1</span>
                            <p class="text-soft small mb-0">Pelanggan mengisi form rekomendasi atau membuka detail paket.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">2</span>
                            <p class="text-soft small mb-0">Sistem menampilkan isi paket dan informasi item.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">3</span>
                            <p class="text-soft small mb-0">Pelanggan memilih varian item pada halaman checkout paket.</p>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">4</span>
                            <p class="text-soft small mb-0">Pesanan diproses dan dapat dicek melalui halaman cek pesanan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>
@endsection
