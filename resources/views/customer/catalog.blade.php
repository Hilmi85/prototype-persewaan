@extends('customer.layouts.master')

@section('title', 'Katalog Pakaian - Quin Salon')

@section('content')
@php
    $rawItems = isset($items) ? collect(method_exists($items, 'items') ? $items->items() : $items) : collect();
    $catalogItems = $rawItems
        ->filter(fn ($item) => \App\Support\ItemOptions::isClothing($item->item_type))
        ->values();
    $availableCategories = isset($categories) ? collect($categories) : collect();

    $displayTotal = isset($items) && method_exists($items, 'total')
        ? $items->total()
        : ($totalItems ?? $catalogItems->count());

    $hasActiveFilter = filled(request('keyword')) || filled(request('category_id')) || filled(request('adat_category')) || filled(request('gender')) || filled(request('sort'));
    $activeFilterCount = collect([request('keyword'), request('category_id'), request('adat_category'), request('gender'), request('sort')])->filter(fn ($value) => filled($value))->count();

    $formatPrice = fn ($value) => 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    $safeImage = fn ($image) => \App\Support\ItemImage::url($image);
@endphp

<section class="container-fluid page-header customer-hero py-5 mb-5 position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container py-5 position-relative">
        <div class="row justify-content-center text-center">
            <div class="col-lg-9 qs-reveal">
                <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                    <i class="fa fa-shirt me-2"></i>Quin Salon • Katalog Pakaian
                </span>

                <h1 class="display-4 text-white fw-bold mb-3">
                    Temukan Pakaian yang Paling Cocok
                </h1>

                <p class="text-white-soft mx-auto mb-4 max-w-760 lh-comfy">
                    Jelajahi pakaian adat, pakaian karnaval, dan koleksi
                    lainnya berdasarkan kategori, tema, gender, serta harga.
                </p>

                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="#katalog-pakaian" class="btn btn-brand rounded-pill px-4 py-3">
                        <i class="fa fa-arrow-down me-2"></i>Lihat Koleksi
                    </a>

                    <a href="{{ route('recommendation.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                        <i class="fa fa-gift me-2"></i>Butuh Rekomendasi?
                    </a>

                    <a href="{{ route('accessories.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                        <i class="fa fa-crown me-2"></i>Lihat Aksesoris
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="katalog-pakaian" class="container-fluid py-5 section-cream">
    <div class="container">
        <div class="row g-4 align-items-stretch mb-4">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Filter Katalog
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-3">
                                Pilih Lebih Cepat
                            </h3>

                            <p class="text-soft lh-comfy mb-4">
                                Gunakan pencarian dan filter untuk menemukan
                                pakaian adat, pakaian karnaval, atau kategori
                                koleksi lainnya.
                            </p>
                        </div>

                        <div class="row g-3">
                            <div class="col-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <h4 class="fw-bold text-brand-dark mb-1">
                                        <span data-count-to="{{ max($displayTotal, 0) }}">0</span>+
                                    </h4>
                                    <small class="text-soft">Item ditemukan</small>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <h4 class="fw-bold text-brand-dark mb-1">
                                        <span data-count-to="{{ max($availableCategories->count(), 0) }}">0</span>+
                                    </h4>
                                    <small class="text-soft">Kategori</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <form method="GET" action="{{ route('catalog') }}">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="catalogKeyword" class="form-label fw-bold text-brand-dark">
                                        Cari pakaian
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-white border-cream">
                                            <i class="fa fa-search text-brand"></i>
                                        </span>
                                        <input type="text"
                                               id="catalogKeyword"
                                               name="keyword"
                                               value="{{ request('keyword') }}"
                                               class="form-control"
                                               placeholder="Contoh: kebaya, karnaval, Jawa, anak-anak...">
                                    </div>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-semibold">Kategori</label>
                                    <select name="category_id" class="form-select rounded-pill">
                                        <option value="">Semua kategori</option>
                                        @foreach($availableCategories as $category)
                                            <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                                                {{ $category->cat_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-semibold">Tema / Adat</label>
                                    <input type="text"
                                           name="adat_category"
                                           value="{{ request('adat_category') }}"
                                           class="form-control rounded-pill"
                                           placeholder="Contoh: Jawa atau Karnaval Nusantara">
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-semibold">Gender</label>
                                    <select name="gender" class="form-select rounded-pill">
                                        <option value="">Semua</option>
                                        <option value="Laki-laki" {{ request('gender') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="Perempuan" {{ request('gender') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                        <option value="Tidak Ditentukan" {{ request('gender') === 'Tidak Ditentukan' ? 'selected' : '' }}>Tidak Ditentukan</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <label class="form-label fw-semibold">Urutkan</label>
                                    <select name="sort" class="form-select rounded-pill">
                                        <option value="">Terbaru</option>
                                        <option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>Harga termurah</option>
                                        <option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>Harga termahal</option>
                                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div class="d-flex flex-wrap gap-2 pt-2">
                                        <button type="submit" class="btn btn-brand rounded-pill px-4">
                                            <i class="fa fa-filter me-2"></i>Terapkan Filter
                                        </button>

                                        <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill px-4">
                                            <i class="fa fa-rotate-left me-2"></i>Reset
                                        </a>

                                        @if($hasActiveFilter)
                                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 align-self-center">
                                                {{ $activeFilterCount }} filter aktif
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if($hasActiveFilter)
            <div class="alert bg-white border-cream rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
                    <div>
                        <strong class="text-brand-dark d-block mb-1">
                            Hasil filter aktif
                        </strong>
                        <span class="text-soft small">
                            Menampilkan {{ $displayTotal }} item sesuai pencarian atau filter yang dipilih.
                        </span>
                    </div>
                    <a href="{{ route('catalog') }}" class="btn btn-sm btn-brand-outline rounded-pill px-4">
                        Hapus Semua Filter
                    </a>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-end mb-4 qs-reveal">
            <div class="col-lg-8">
                <span class="section-eyebrow d-inline-block mb-2">
                    Katalog Pakaian
                </span>

                <h2 class="section-title fw-bold mb-2">
                    Koleksi yang Tersedia
                </h2>

                <p class="text-soft mb-0 max-w-760">
                    Pilih item, cek detail varian, lalu masukkan ke keranjang sesuai tanggal sewa yang dibutuhkan.
                </p>
            </div>

            <div class="col-lg-4 text-lg-end">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    <a href="{{ route('rias.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                        <i class="fa fa-wand-magic-sparkles me-2"></i>Lihat Jasa Rias
                    </a>

                    <a href="{{ route('recommendation.index') }}" class="btn btn-brand rounded-pill px-4 py-3">
                        <i class="fa fa-gift me-2"></i>Coba Rekomendasi
                    </a>
                </div>
            </div>
        </div>

        @if($catalogItems->count())
            <div class="row g-4 qs-stagger">
                @foreach($catalogItems as $item)
                    @php
                        $activeVariants = $item->itemVariants ? $item->itemVariants->where('is_active', true)->where('available_stock', '>', 0) : collect();
                        $availableStock = $activeVariants->sum('available_stock');
                        $minVariantPrice = $activeVariants->min('daily_price');
                        $finalPrice = $minVariantPrice ?: $item->price;
                        $itemImageSrcset = $item->image_srcset;
                    @endphp

                    <div class="col-md-6 col-xl-4">
                        <div class="card catalog-card border-0 rounded-brand h-100 overflow-hidden qs-hover-lift">
                            <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                                <img src="{{ $safeImage($item->img) }}"
                                     @if($itemImageSrcset) srcset="{{ $itemImageSrcset }}" sizes="(max-width: 767px) 92vw, (max-width: 1199px) 46vw, 31vw" @endif
                                     class="w-100 h-100 object-fit-cover qs-catalog-product-photo"
                                     alt="{{ $item->name }}"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                            </div>

                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="catalog-chip">
                                        <i class="fa fa-tag me-1"></i>{{ $item->category->cat_name ?? 'Pakaian' }}
                                    </span>

                                    @if($item->adat_category)
                                        <span class="catalog-chip catalog-chip-primary">
                                            <i class="fa fa-location-dot me-1"></i>{{ $item->adat_category }}
                                        </span>
                                    @endif

                                    @if($availableStock > 0)
                                        <span class="catalog-chip catalog-chip-success">
                                            <i class="fa fa-check me-1"></i>Stok {{ $availableStock }}
                                        </span>
                                    @else
                                        <span class="catalog-chip catalog-chip-warning">
                                            <i class="fa fa-clock me-1"></i>Cek Stok
                                        </span>
                                    @endif
                                </div>

                                <h5 class="catalog-title-compact fw-bold mb-2">
                                    {{ $item->name }}
                                </h5>

                                <p class="catalog-desc-compact text-soft small mb-4">
                                    {{ \Illuminate\Support\Str::limit($item->description ?: 'Belum ada deskripsi item.', 110) }}
                                </p>

                                <div class="bg-cream-soft border-cream rounded-brand p-3 mt-auto mb-3">
                                    <div class="d-flex justify-content-between align-items-end gap-3">
                                        <div>
                                            <small class="text-soft d-block mb-1">Harga mulai</small>
                                            <div class="price-text">
                                                {{ $formatPrice($finalPrice) }}
                                                <small>/3 hari</small>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-soft d-block mb-1">Gender</small>
                                            <strong class="text-brand-dark">{{ $item->gender ?? 'Umum' }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <a href="{{ route('catalog.show', $item->id) }}" class="btn btn-brand rounded-pill w-100">
                                    <i class="fa fa-eye me-2"></i>Lihat Detail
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
                        <i class="fa fa-shirt"></i>
                    </div>

                    <h4 class="fw-bold text-brand-dark mb-2">
                        Katalog tidak ditemukan
                    </h4>

                    <p class="text-soft mb-4">
                        Belum ada item yang cocok dengan filter saat ini. Coba ubah kata kunci atau reset filter.
                    </p>

                    <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill px-4">
                        Reset Katalog
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
