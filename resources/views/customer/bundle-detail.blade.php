@extends('customer.layouts.master')

@section('title', ($bundle->bundle_name ?? 'Detail Paket') . ' - Quin Salon')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | Persiapan data paket
    |--------------------------------------------------------------------------
    */

    $bundleItems = collect(
        $bundle->bundleItems ?? []
    );

    $formatPrice = function ($value) {
        return 'Rp' . number_format(
            (float) ($value ?? 0),
            0,
            ',',
            '.'
        );
    };

    /*
     * Beberapa proyek lama mungkin belum memiliki kolom is_active.
     * Jika atribut tidak tersedia, bundle dianggap aktif agar halaman
     * lama tetap kompatibel.
     */
    $bundleAttributes = method_exists($bundle, 'getAttributes')
        ? $bundle->getAttributes()
        : [];

    $bundleActive = array_key_exists(
        'is_active',
        $bundleAttributes
    )
        ? (bool) $bundle->is_active
        : true;

    /*
    |--------------------------------------------------------------------------
    | Normalisasi seluruh item paket
    |--------------------------------------------------------------------------
    |
    | Setiap bundle item dibuat menjadi data ringkas agar pemeriksaan:
    | - item hilang,
    | - layanan rias,
    | - varian aktif,
    | - stok,
    | - jumlah kebutuhan,
    | - status wajib/opsional
    | dilakukan dengan cara yang sama.
    |
    */

    $bundleRows = $bundleItems
        ->map(function ($bundleItem) {
            $item = $bundleItem->item ?? null;

            $quantity = max(
                1,
                (int) ($bundleItem->quantity ?? 1)
            );

            $isRequired = is_null(
                $bundleItem->is_required ?? null
            )
                ? true
                : (bool) $bundleItem->is_required;

            $itemType = $item
                ? strtolower(
                    trim(
                        (string) (
                            $item->item_type ?? ''
                        )
                    )
                )
                : '';

            $isService = in_array(
                $itemType,
                [
                    'jasa_rias',
                    'jasa rias',
                    'jasa',
                    'service',
                    'layanan',
                ],
                true
            );

            $variants = $item
                ? collect(
                    $item->itemVariants ?? []
                )
                : collect();

            /*
             * Varian dianggap tersedia ketika:
             * 1. Varian aktif.
             * 2. Stok tersedia minimal sama dengan jumlah item paket.
             */
            $availableVariants = $variants
                ->filter(
                    function ($variant) use ($quantity) {
                        if (!$variant) {
                            return false;
                        }

                        $variantActive = is_null(
                            $variant->is_active ?? null
                        )
                            ? true
                            : (bool) $variant->is_active;

                        $availableStock =
                            $variant->available_stock
                            ?? $variant->stock
                            ?? 0;

                        return $variantActive
                            && (int) $availableStock >= $quantity;
                    }
                )
                ->values();

            /*
             * Layanan tidak membutuhkan varian stok.
             * Ketersediaan jadwal diperiksa pada proses booking.
             */
            $itemAvailable = (bool) $item
                && (
                    $isService
                    || $availableVariants->isNotEmpty()
                );

            $itemImage = (
                $item
                && !empty($item->img)
            )
                ? asset(
                    'img_item_upload/' . $item->img
                )
                : asset(
                    'img_item_upload/default.jpg'
                );

            $categoryName = '-';

            if (
                $item
                && isset($item->category)
                && $item->category
            ) {
                $categoryName =
                    $item->category->cat_name
                    ?? $item->category->name
                    ?? '-';
            }

            $itemTypeLabel = $itemType !== ''
                ? ucwords(
                    str_replace(
                        ['_', '-'],
                        ' ',
                        $itemType
                    )
                )
                : '-';

            return [
                'bundle_item' => $bundleItem,
                'item' => $item,
                'quantity' => $quantity,
                'is_required' => $isRequired,
                'is_service' => $isService,
                'is_available' => $itemAvailable,
                'variants' => $variants,
                'available_variants' => $availableVariants,
                'image' => $itemImage,
                'category_name' => $categoryName,
                'type_label' => $itemTypeLabel,
            ];
        })
        ->values();

    /*
    |--------------------------------------------------------------------------
    | Statistik dan status paket
    |--------------------------------------------------------------------------
    */

    $totalItems = $bundleRows->count();

    $availableItems = $bundleRows
        ->where('is_available', true)
        ->count();

    $unavailableItems = $bundleRows
        ->where('is_available', false)
        ->count();

    $requiredItems = $bundleRows
        ->where('is_required', true)
        ->count();

    $optionalItems = $bundleRows
        ->where('is_required', false)
        ->count();

    $requiredUnavailableItems = $bundleRows
        ->filter(function ($row) {
            return $row['is_required']
                && !$row['is_available'];
        })
        ->count();

    $optionalUnavailableItems = $bundleRows
        ->filter(function ($row) {
            return !$row['is_required']
                && !$row['is_available'];
        })
        ->count();

    $availabilityPercent = $totalItems > 0
        ? (int) round(
            ($availableItems / $totalItems) * 100
        )
        : 0;

    /*
     * Checkout hanya diperbolehkan apabila:
     * - bundle aktif,
     * - bundle memiliki isi,
     * - seluruh item wajib tersedia.
     */
    $canCheckout = $bundleActive
        && $totalItems > 0
        && $requiredUnavailableItems === 0;

    if (!$bundleActive) {
        $bundleStatusLabel = 'Paket Nonaktif';
        $bundleStatusClass = 'bg-secondary';
    } elseif ($totalItems === 0) {
        $bundleStatusLabel = 'Isi Paket Belum Diatur';
        $bundleStatusClass = 'bg-warning text-dark';
    } elseif ($requiredUnavailableItems > 0) {
        $bundleStatusLabel = 'Belum Siap Dipesan';
        $bundleStatusClass = 'bg-danger';
    } elseif ($optionalUnavailableItems > 0) {
        $bundleStatusLabel = 'Tersedia dengan Catatan';
        $bundleStatusClass = 'bg-warning text-dark';
    } else {
        $bundleStatusLabel = 'Siap Dipesan';
        $bundleStatusClass = 'bg-success';
    }

    /*
    |--------------------------------------------------------------------------
    | Gambar utama
    |--------------------------------------------------------------------------
    */

    $firstImageRow = $bundleRows
        ->first(function ($row) {
            return $row['item']
                && !empty($row['item']->img);
        });

    $heroImage = $firstImageRow
        ? $firstImageRow['image']
        : asset('img_item_upload/default.jpg');

    $bundleCode = $bundle->bundle_code
        ?? 'Belum tersedia';
@endphp

{{-- BREADCRUMB --}}
<section class="container-fluid section-cream border-bottom">
    <div class="container py-3">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                    <a
                        href="{{ route('home') }}"
                        class="text-decoration-none text-brand"
                    >
                        Beranda
                    </a>
                </li>

                <li class="breadcrumb-item">
                    <a
                        href="{{ route('catalog') }}"
                        class="text-decoration-none text-brand"
                    >
                        Katalog
                    </a>
                </li>

                <li
                    class="breadcrumb-item active"
                    aria-current="page"
                >
                    {{ \Illuminate\Support\Str::limit(
                        $bundle->bundle_name ?? 'Detail Paket',
                        45
                    ) }}
                </li>
            </ol>
        </nav>
    </div>
</section>

{{-- HERO --}}
<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge badge-glass rounded-pill px-4 py-2">
                            <i class="fa fa-box-open me-2"></i>
                            Detail Paket Quin Salon
                        </span>

                        <span class="badge {{ $bundleStatusClass }} rounded-pill px-4 py-2">
                            {{ $bundleStatusLabel }}
                        </span>
                    </div>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        {{ $bundle->bundle_name ?? 'Detail Paket' }}
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        {{ $bundle->description
                            ?: 'Paket ini berisi kombinasi item dan layanan Quin Salon untuk membantu memenuhi kebutuhan acara Anda.' }}
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a
                            href="#bundle-content"
                            class="btn btn-brand rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-arrow-down me-2"></i>
                            Lihat Isi Paket
                        </a>

                        @if($canCheckout)
                            <a
                                href="{{ route(
                                    'checkout.bundle.show',
                                    $bundle->id
                                ) }}"
                                class="btn btn-cream rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-cart-shopping me-2"></i>
                                Lanjut Checkout
                            </a>
                        @else
                            <a
                                href="#availability-notice"
                                class="btn btn-cream rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-circle-info me-2"></i>
                                Lihat Status Paket
                            </a>
                        @endif

                        <a
                            href="{{ route('recommendation.index') }}"
                            class="btn btn-ghost-light rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-wand-magic-sparkles me-2"></i>
                            Cari Rekomendasi
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalItems }}">
                                        0
                                    </span>
                                </div>

                                <small class="text-white-muted">
                                    Total item
                                </small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $availableItems }}">
                                        0
                                    </span>
                                </div>

                                <small class="text-white-muted">
                                    Item tersedia
                                </small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $requiredItems }}">
                                        0
                                    </span>
                                </div>

                                <small class="text-white-muted">
                                    Item wajib
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- HERO CARD --}}
            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal qs-hover-lift">
                    <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                        <img
                            src="{{ $heroImage }}"
                            class="w-100 h-100 object-fit-cover"
                            alt="{{ $bundle->bundle_name ?? 'Paket Quin Salon' }}"
                            loading="eager"
                            onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                        >
                    </div>

                    <div class="card-body p-4 bg-white">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2">
                                Harga Paket
                            </span>

                            <span class="badge {{ $bundleStatusClass }} rounded-pill px-3 py-2">
                                {{ $bundleStatusLabel }}
                            </span>
                        </div>

                        <div class="display-6 fw-bold text-brand mb-3">
                            {{ $formatPrice($bundle->price) }}
                        </div>

                        <p class="text-soft small mb-4">
                            Harga mengikuti data paket. Pilihan ukuran,
                            warna, dan varian dilakukan pada tahap checkout.
                        </p>

                        <div class="d-grid gap-2">
                            @if($canCheckout)
                                <a
                                    href="{{ route(
                                        'checkout.bundle.show',
                                        $bundle->id
                                    ) }}"
                                    class="btn btn-brand rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-cart-shopping me-2"></i>
                                    Pilih Varian dan Checkout
                                </a>
                            @else
                                <button
                                    type="button"
                                    class="btn btn-secondary rounded-pill px-4 py-3"
                                    disabled
                                >
                                    <i class="fa fa-circle-exclamation me-2"></i>
                                    Checkout Belum Tersedia
                                </button>
                            @endif

                            <a
                                href="{{ route('recommendation.index') }}"
                                class="btn btn-brand-outline rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-rotate-left me-2"></i>
                                Cari Paket Lain
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- DETAIL CONTENT --}}
<section
    id="bundle-content"
    class="container-fluid py-5 section-cream"
>
    <div class="container py-lg-4">
        {{-- SESSION SUCCESS --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>

                {{ session('success') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        {{-- SESSION ERROR --}}
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>

                {{ session('error') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        {{-- STATUS KETERSEDIAAN --}}
        <div
            id="availability-notice"
            class="mb-4"
        >
            @if(!$bundleActive)
                <div class="alert alert-secondary border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-ban fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Paket sedang tidak aktif.
                            </strong>

                            <div class="small mt-1">
                                Paket ini masih dapat dilihat, tetapi belum
                                dapat dipesan sampai diaktifkan kembali oleh admin.
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($totalItems === 0)
                <div class="alert alert-warning border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-triangle-exclamation fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Isi paket belum diatur.
                            </strong>

                            <div class="small mt-1">
                                Admin perlu menambahkan item atau layanan ke
                                dalam paket sebelum checkout dapat dilakukan.
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($requiredUnavailableItems > 0)
                <div class="alert alert-danger border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-circle-exclamation fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Paket belum dapat dipesan.
                            </strong>

                            <div class="small mt-1">
                                Terdapat
                                <strong>
                                    {{ $requiredUnavailableItems }}
                                </strong>
                                item wajib yang belum mempunyai varian atau
                                stok yang cukup.
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($optionalUnavailableItems > 0)
                <div class="alert alert-warning border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-circle-info fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Paket tetap dapat dipesan.
                            </strong>

                            <div class="small mt-1">
                                Terdapat
                                <strong>
                                    {{ $optionalUnavailableItems }}
                                </strong>
                                item opsional yang stoknya belum tersedia.
                                Item wajib tetap tersedia.
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-success border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-circle-check fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Paket siap dipesan.
                            </strong>

                            <div class="small mt-1">
                                Semua item wajib memiliki layanan atau varian
                                dengan stok yang mencukupi.
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="row g-4 align-items-start">
            {{-- KOLOM UTAMA --}}
            <div class="col-lg-7">
                {{-- INFORMASI PAKET --}}
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Informasi Paket
                                </span>

                                <h2 class="fw-bold text-brand-dark mb-3">
                                    {{ $bundle->bundle_name ?? 'Paket Quin Salon' }}
                                </h2>

                                <p class="text-soft lh-comfy mb-0">
                                    {{ $bundle->description
                                        ?: 'Paket ini membantu pelanggan memilih kombinasi item dan layanan secara lebih praktis.' }}
                                </p>
                            </div>

                            <span class="badge {{ $bundleStatusClass }} rounded-pill align-self-start px-3 py-2">
                                {{ $bundleStatusLabel }}
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Kode Paket
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $bundleCode }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Status Paket
                                    </small>

                                    <strong class="{{ $canCheckout ? 'text-success' : 'text-warning' }}">
                                        {{ $bundleStatusLabel }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Jumlah Item
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $totalItems }} item
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Komposisi Paket
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $requiredItems }} wajib
                                        ·
                                        {{ $optionalItems }} opsional
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info text-brand mt-1"></i>

                                <div class="small text-soft">
                                    Paket ini dapat ditampilkan dari katalog
                                    atau sebagai hasil rule rekomendasi yang
                                    dikelola admin. Ukuran bukan kondisi utama
                                    rule dan dipilih pada proses checkout.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ISI PAKET --}}
                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Isi Paket
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-2">
                                    Item dan Layanan dalam Paket
                                </h3>

                                <p class="text-soft mb-0">
                                    Periksa jumlah, tipe, status wajib, varian,
                                    serta ketersediaan setiap item.
                                </p>
                            </div>

                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                {{ $totalItems }} item
                            </span>
                        </div>

                        @if($bundleRows->isNotEmpty())
                            <div class="row g-3 qs-stagger">
                                @foreach($bundleRows as $row)
                                    @php
                                        $bundleItem = $row['bundle_item'];
                                        $item = $row['item'];
                                        $quantity = $row['quantity'];
                                        $isRequired = $row['is_required'];
                                        $isService = $row['is_service'];
                                        $itemAvailable = $row['is_available'];
                                        $availableVariants = $row['available_variants'];
                                        $itemImage = $row['image'];
                                        $categoryName = $row['category_name'];
                                        $itemTypeLabel = $row['type_label'];
                                    @endphp

                                    <div class="col-12">
                                        <div class="bundle-item-box h-100">
                                            <div class="d-flex flex-column flex-sm-row gap-3">
                                                <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                    <img
                                                        src="{{ $itemImage }}"
                                                        alt="{{ $item
                                                            ? ($item->name ?? 'Item Paket')
                                                            : 'Item tidak ditemukan' }}"
                                                        width="110"
                                                        height="110"
                                                        class="object-fit-cover"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                                                    >
                                                </div>

                                                <div class="flex-grow-1">
                                                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-2">
                                                        <div>
                                                            <h5 class="fw-bold text-brand-dark mb-1">
                                                                {{ $item
                                                                    ? ($item->name ?? 'Item Paket')
                                                                    : 'Item tidak ditemukan' }}
                                                            </h5>

                                                            <div class="d-flex flex-wrap gap-1">
                                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                    Qty {{ $quantity }}
                                                                </span>

                                                                @if($isRequired)
                                                                    <span class="badge bg-brand rounded-pill">
                                                                        Wajib
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-secondary rounded-pill">
                                                                        Opsional
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>

                                                        @if($itemAvailable)
                                                            <span class="badge bg-success rounded-pill align-self-start px-3 py-2">
                                                                <i class="fa fa-circle-check me-1"></i>
                                                                Tersedia
                                                            </span>
                                                        @else
                                                            <span class="badge {{ $isRequired ? 'bg-danger' : 'bg-warning text-dark' }} rounded-pill align-self-start px-3 py-2">
                                                                <i class="fa fa-circle-exclamation me-1"></i>

                                                                {{ $isRequired
                                                                    ? 'Belum Tersedia'
                                                                    : 'Opsional Kosong' }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <p class="text-soft small mb-3">
                                                        @if($item)
                                                            {{ \Illuminate\Support\Str::limit(
                                                                $item->description
                                                                    ?: 'Item atau layanan yang termasuk di dalam paket.',
                                                                120
                                                            ) }}
                                                        @else
                                                            Data item tidak ditemukan. Admin perlu
                                                            memeriksa relasi bundle item.
                                                        @endif
                                                    </p>

                                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            <i class="fa fa-tags me-1"></i>
                                                            {{ $categoryName }}
                                                        </span>

                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            <i class="fa fa-layer-group me-1"></i>
                                                            {{ $itemTypeLabel }}
                                                        </span>

                                                        @if($isService)
                                                            <span class="badge bg-info rounded-pill">
                                                                <i class="fa fa-calendar-check me-1"></i>
                                                                Konfirmasi Jadwal
                                                            </span>
                                                        @else
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                {{ $availableVariants->count() }}
                                                                varian siap
                                                            </span>
                                                        @endif
                                                    </div>

                                                    @if($isService)
                                                        <div class="alert alert-info py-2 px-3 mb-0">
                                                            <small>
                                                                Layanan tidak membutuhkan varian stok.
                                                                Ketersediaan jadwal dikonfirmasi pada
                                                                proses booking.
                                                            </small>
                                                        </div>
                                                    @elseif($availableVariants->isNotEmpty())
                                                        <div class="border-top pt-3">
                                                            <small class="text-soft d-block mb-2">
                                                                Varian yang dapat dipilih:
                                                            </small>

                                                            <div class="d-flex flex-wrap gap-1">
                                                                @foreach($availableVariants->take(4) as $variant)
                                                                    @php
                                                                        $variantStock =
                                                                            $variant->available_stock
                                                                            ?? $variant->stock
                                                                            ?? 0;
                                                                    @endphp

                                                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                        {{ $variant->size ?? 'Ukuran -' }}
                                                                        /
                                                                        {{ $variant->color ?? 'Warna -' }}
                                                                        · stok
                                                                        {{ $variantStock }}
                                                                    </span>
                                                                @endforeach

                                                                @if($availableVariants->count() > 4)
                                                                    <span class="badge bg-light text-brand-dark border rounded-pill">
                                                                        +{{ $availableVariants->count() - 4 }}
                                                                        varian lainnya
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="alert {{ $isRequired ? 'alert-danger' : 'alert-warning' }} py-2 px-3 mb-0">
                                                            <small>
                                                                Tidak ada varian aktif dengan stok
                                                                minimal {{ $quantity }} unit.
                                                            </small>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-5">
                                <div class="empty-icon mb-3">
                                    <i class="fa fa-box-open"></i>
                                </div>

                                <h5 class="fw-bold text-brand-dark mb-2">
                                    Isi Paket Belum Tersedia
                                </h5>

                                <p class="text-soft mb-0">
                                    Admin belum menambahkan item atau layanan
                                    ke dalam paket ini.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- SIDEBAR --}}
            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg sticky-summary qs-reveal mb-4">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Ringkasan Paket
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-4">
                            {{ $bundle->bundle_name ?? 'Paket Quin Salon' }}
                        </h3>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">
                                Total harga paket
                            </small>

                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($bundle->price) }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">
                                Status
                            </span>

                            <span class="badge {{ $bundleStatusClass }} rounded-pill">
                                {{ $bundleStatusLabel }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">
                                Total item
                            </span>

                            <strong class="text-brand-dark">
                                {{ $totalItems }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">
                                Item tersedia
                            </span>

                            <strong class="text-success">
                                {{ $availableItems }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">
                                Item belum tersedia
                            </span>

                            <strong class="{{ $unavailableItems > 0 ? 'text-warning' : 'text-success' }}">
                                {{ $unavailableItems }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">
                                Item wajib bermasalah
                            </span>

                            <strong class="{{ $requiredUnavailableItems > 0 ? 'text-danger' : 'text-success' }}">
                                {{ $requiredUnavailableItems }}
                            </strong>
                        </div>

                        <div class="mt-4">
                            <div class="d-flex justify-content-between gap-3 mb-2">
                                <small class="text-soft">
                                    Ketersediaan isi paket
                                </small>

                                <strong class="text-brand-dark">
                                    {{ $availabilityPercent }}%
                                </strong>
                            </div>

                            <div
                                class="progress"
                                role="progressbar"
                                aria-label="Ketersediaan isi paket"
                                aria-valuenow="{{ $availabilityPercent }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                style="height: 10px;"
                            >
                                <div
                                    class="progress-bar"
                                    style="width: {{ $availabilityPercent }}%;"
                                ></div>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4">
                            <div class="small text-soft">
                                @if($canCheckout)
                                    Semua item wajib tersedia. Ukuran dan
                                    varian dipilih pada halaman checkout.
                                @elseif($requiredUnavailableItems > 0)
                                    Checkout dinonaktifkan karena terdapat
                                    item wajib yang belum tersedia.
                                @elseif(!$bundleActive)
                                    Checkout dinonaktifkan karena paket
                                    sedang tidak aktif.
                                @else
                                    Checkout belum tersedia karena isi paket
                                    belum lengkap.
                                @endif
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            @if($canCheckout)
                                <a
                                    href="{{ route(
                                        'checkout.bundle.show',
                                        $bundle->id
                                    ) }}"
                                    class="btn btn-brand rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-cart-shopping me-2"></i>
                                    Pilih Varian dan Checkout
                                </a>
                            @else
                                <button
                                    type="button"
                                    class="btn btn-secondary rounded-pill px-4 py-3"
                                    disabled
                                >
                                    <i class="fa fa-lock me-2"></i>
                                    Checkout Belum Tersedia
                                </button>
                            @endif

                            <a
                                href="{{ route('recommendation.index') }}"
                                class="btn btn-brand-outline rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-wand-magic-sparkles me-2"></i>
                                Cari Rekomendasi Lain
                            </a>

                            <a
                                href="{{ route('catalog') }}"
                                class="btn btn-brand-outline rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-shirt me-2"></i>
                                Kembali ke Katalog
                            </a>
                        </div>
                    </div>
                </div>

                {{-- ALUR PEMESANAN --}}
                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Alur Pemesanan
                        </span>

                        <h5 class="fw-bold text-brand-dark mb-4">
                            Cara Memesan Paket
                        </h5>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                1
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Periksa isi paket
                                </h6>

                                <p class="text-soft small mb-0">
                                    Pastikan item dan layanan sesuai dengan
                                    kebutuhan acara Anda.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                2
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Pilih varian
                                </h6>

                                <p class="text-soft small mb-0">
                                    Pilih ukuran dan warna item fisik pada
                                    halaman checkout.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                3
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Lengkapi data sewa
                                </h6>

                                <p class="text-soft small mb-0">
                                    Masukkan identitas, tanggal sewa,
                                    dan informasi pemesanan.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                4
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Pantau pesanan
                                </h6>

                                <p class="text-soft small mb-0">
                                    Status pesanan dapat diperiksa melalui
                                    halaman cek pesanan.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
