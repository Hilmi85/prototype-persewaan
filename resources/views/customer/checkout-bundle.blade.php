@extends('customer.layouts.master')

@section('title', 'Checkout Paket - Quin Salon')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | Data utama paket
    |--------------------------------------------------------------------------
    */

    $bundleItems = collect(
        $bundle->bundleItems ?? []
    );

    $bundlePrice =
        $bundle->price
        ?? $bundle->bundle_price
        ?? 0;

    $contactData = $contact ?? null;
    $recommendationInput = $recommendationInput ?? [];

    /*
     * Rental terms dapat dikirim dari controller.
     * Service hanya digunakan sebagai fallback agar tetap kompatibel
     * dengan controller lama.
     */
    $rentalTermsService = app(\App\Services\RentalTermsService::class);
    $rentalTermsList = collect(
        $rentalTerms
        ?? $rentalTermsService->rules()
    )
        ->filter()
        ->values();

    $todayDate = now()->toDateString();

    /*
    |--------------------------------------------------------------------------
    | Nilai lama form
    |--------------------------------------------------------------------------
    */

    $eventDateValue = old('event_date', $recommendationInput['tanggal_mulai_sewa'] ?? '');
    $rentalStartValue = old('rental_start', $recommendationInput['tanggal_mulai_sewa'] ?? '');
    $rentalEndValue = old('rental_end', $recommendationInput['tanggal_selesai_sewa'] ?? '');
    $serviceDateValue = old('service_date', old('makeup_date', $eventDateValue));
    $serviceTimeValue = old('service_time', '08:00');
    $servicePeopleValue = max(1, (int) old('service_people_count', 1));
    $serviceLocationTypeValue = old(
        'service_location_type',
        \App\Support\MakeupServiceOptions::LOCATION_SALON
    );
    $serviceLocationAddressValue = old('service_location_address', '');

    $selectedGender = (string) old(
        'gender',
        $recommendationInput['gender'] ?? $bundle->gender ?? 'Tidak Ditentukan'
    );

    $selectedBudget = (string) old(
        'budget',
        $recommendationInput['budget'] ?? $bundle->budget_category ?? 'Custom'
    );

    $selectedPaymentMethod = (string) old(
        'payment_method',
        'tunai'
    );

    /*
    |--------------------------------------------------------------------------
    | Status bundle
    |--------------------------------------------------------------------------
    */

    $bundleAttributes = method_exists(
        $bundle,
        'getAttributes'
    )
        ? $bundle->getAttributes()
        : [];

    $bundleActive = array_key_exists(
        'is_active',
        $bundleAttributes
    )
        ? (bool) $bundle->is_active
        : true;

    $bundleIsCustom = (bool) (
        $bundle->is_custom ?? false
    );

    /*
    |--------------------------------------------------------------------------
    | Normalisasi item paket
    |--------------------------------------------------------------------------
    */

    $bundleRows = $bundleItems
        ->map(function ($bundleItem) {
            $item = $bundleItem->item ?? null;

            $quantity = max(
                1,
                (int) (
                    $bundleItem->quantity
                    ?? 1
                )
            );

            $isRequired = is_null(
                $bundleItem->is_required
                ?? null
            )
                ? true
                : (bool) $bundleItem->is_required;

            $isService = \App\Support\ItemOptions::isService(
                $item?->item_type
            );

            $variants = $item
                ? collect(
                    $item->itemVariants
                    ?? []
                )
                : collect();

            /*
             * Varian tersedia harus:
             * 1. Aktif.
             * 2. Stok minimal sesuai jumlah item di dalam bundle.
             */
            $availableVariants = $variants
                ->filter(
                    function ($variant) use ($quantity) {
                        if (!$variant) {
                            return false;
                        }

                        $variantActive = is_null(
                            $variant->is_active
                            ?? null
                        )
                            ? true
                            : (bool) $variant->is_active;

                        $availableStock =
                            $variant->available_stock
                            ?? $variant->stock
                            ?? 0;

                        return $variantActive
                            && (int) $availableStock
                                >= $quantity;
                    }
                )
                ->values();

            /*
             * Jasa rias dianggap tersedia pada tahap ini.
             * Jadwal layanan diperiksa kembali ketika pesanan diproses.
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
                    'img_item_upload/'
                    . $item->img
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

            $itemTypeLabel = $item
                ? \App\Support\ItemOptions::label(
                    $item->item_type
                )
                : '-';

            return [
                'bundle_item' => $bundleItem,
                'item' => $item,
                'quantity' => $quantity,
                'is_required' => $isRequired,
                'is_service' => $isService,
                'is_available' => $itemAvailable,
                'available_variants' => $availableVariants,
                'image' => $itemImage,
                'category_name' => $categoryName,
                'type_label' => $itemTypeLabel,
            ];
        })
        ->values();

    /*
    |--------------------------------------------------------------------------
    | Statistik paket
    |--------------------------------------------------------------------------
    */

    $totalItems = $bundleRows->count();

    $totalRequiredItems = $bundleRows
        ->where('is_required', true)
        ->count();

    $totalOptionalItems = $bundleRows
        ->where('is_required', false)
        ->count();

    $totalServiceItems = $bundleRows
        ->where('is_service', true)
        ->count();

    $totalVariantItems = $bundleRows
        ->where('is_service', false)
        ->count();

    $totalAvailableItems = $bundleRows
        ->where('is_available', true)
        ->count();

    $totalAvailableVariantItems = $bundleRows
        ->filter(function ($row) {
            return !$row['is_service']
                && $row['is_available'];
        })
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

    $bundleIncludesMakeupService =
        $totalServiceItems > 0;
    $bundleIncludesRentalItems =
        $totalVariantItems > 0;

    /*
     * Nilai butuh_rias mengikuti isi paket.
     * Customer tidak dapat mengubah komposisi bundle melalui checkout.
     */
    $butuhRiasValue = $bundleIncludesMakeupService
        ? '1'
        : '0';

    /*
     * Checkout hanya boleh dilakukan apabila:
     * - bundle aktif,
     * - memiliki isi,
     * - seluruh item wajib tersedia.
     *
     * Item opsional yang kosong tidak memblokir checkout.
     */
    $cannotCheckout =
        !$bundleActive
        || $bundleRows->isEmpty()
        || $requiredUnavailableItems > 0;

    $canCheckout = !$cannotCheckout;

    /*
    |--------------------------------------------------------------------------
    | Status paket
    |--------------------------------------------------------------------------
    */

    if (!$bundleActive) {
        $checkoutStatusLabel =
            'Paket Nonaktif';

        $checkoutStatusClass =
            'bg-secondary';
    } elseif ($bundleRows->isEmpty()) {
        $checkoutStatusLabel =
            'Isi Paket Belum Diatur';

        $checkoutStatusClass =
            'bg-warning text-dark';
    } elseif ($requiredUnavailableItems > 0) {
        $checkoutStatusLabel =
            'Item Wajib Belum Tersedia';

        $checkoutStatusClass =
            'bg-danger';
    } elseif ($optionalUnavailableItems > 0) {
        $checkoutStatusLabel =
            'Tersedia dengan Catatan';

        $checkoutStatusClass =
            'bg-warning text-dark';
    } else {
        $checkoutStatusLabel =
            'Siap Checkout';

        $checkoutStatusClass =
            'bg-success';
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
        : asset(
            'img_item_upload/default.jpg'
        );

    $formatPrice = function ($value) {
        return 'Rp' . number_format(
            (float) ($value ?? 0),
            0,
            ',',
            '.'
        );
    };
@endphp

{{-- BREADCRUMB --}}
<section class="container-fluid section-cream border-bottom">
    <div class="container py-3">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                    <a
                        href="{{ route('home') }}"
                        class="text-brand text-decoration-none"
                    >
                        Beranda
                    </a>
                </li>

                <li class="breadcrumb-item">
                    <a
                        href="{{ route('catalog') }}"
                        class="text-brand text-decoration-none"
                    >
                        Katalog
                    </a>
                </li>

                <li class="breadcrumb-item">
                    <a
                        href="{{ route(
                            'bundle.show',
                            $bundle->id
                        ) }}"
                        class="text-brand text-decoration-none"
                    >
                        Detail Paket
                    </a>
                </li>

                <li
                    class="breadcrumb-item active"
                    aria-current="page"
                >
                    Checkout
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
                            <i class="fa fa-cart-shopping me-2"></i>
                            Checkout Paket Quin Salon
                        </span>

                        <span class="badge {{ $checkoutStatusClass }} rounded-pill px-4 py-2">
                            {{ $checkoutStatusLabel }}
                        </span>
                    </div>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Lengkapi Pemesanan Paket
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Isi data customer, tentukan jadwal acara dan sewa,
                        pilih varian item, lalu setujui aturan persewaan.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        @if($canCheckout)
                            <a
                                href="#checkout-bundle-form"
                                class="btn btn-brand rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-arrow-down me-2"></i>
                                Isi Checkout
                            </a>
                        @else
                            <a
                                href="#checkout-status"
                                class="btn btn-brand rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-circle-info me-2"></i>
                                Lihat Kendala
                            </a>
                        @endif

                        <a
                            href="{{ route(
                                'bundle.show',
                                $bundle->id
                            ) }}"
                            class="btn btn-ghost-light rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-box-open me-2"></i>
                            Detail Paket
                        </a>

                        <a
                            href="{{ route('recommendation.index') }}"
                            class="btn btn-cream rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-wand-magic-sparkles me-2"></i>
                            Cari Paket Lain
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
                                    Item paket
                                </small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalAvailableItems }}">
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
                                    <span data-count-to="{{ $totalRequiredItems }}">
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
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2">
                                {{ $bundleIsCustom
                                    ? 'Paket Custom'
                                    : 'Paket Bundling' }}
                            </span>

                            <span class="badge {{ $checkoutStatusClass }} rounded-pill px-3 py-2">
                                {{ $checkoutStatusLabel }}
                            </span>
                        </div>

                        <h4 class="fw-bold text-brand-dark mb-2">
                            {{ $bundle->bundle_name
                                ?? 'Paket Quin Salon' }}
                        </h4>

                        <p class="text-soft small mb-4">
                            {{ \Illuminate\Support\Str::limit(
                                $bundle->description
                                    ?: 'Paket bundling Quin Salon untuk memenuhi kebutuhan acara pelanggan.',
                                120
                            ) }}
                        </p>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white">
                            <small class="text-white-muted d-block mb-1">
                                Harga paket
                            </small>

                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($bundlePrice) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- FORM CHECKOUT --}}
<section
    id="checkout-bundle-form"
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

        {{-- VALIDATION ERROR --}}
        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="d-flex gap-3">
                    <i class="fa fa-triangle-exclamation fs-4 mt-1"></i>

                    <div>
                        <strong>
                            Data checkout belum valid.
                        </strong>

                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>
                                    {{ $error }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- STATUS CHECKOUT --}}
        <div
            id="checkout-status"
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
                                Checkout tidak dapat dilakukan sampai
                                paket diaktifkan kembali oleh admin.
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($bundleRows->isEmpty())
                <div class="alert alert-warning border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="d-flex gap-3">
                        <i class="fa fa-box-open fs-4 mt-1"></i>

                        <div>
                            <strong>
                                Isi paket belum tersedia.
                            </strong>

                            <div class="small mt-1">
                                Admin perlu menambahkan item atau layanan
                                sebelum paket dapat dipesan.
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
                                Checkout belum dapat dilanjutkan.
                            </strong>

                            <div class="small mt-1">
                                Terdapat
                                <strong>
                                    {{ $requiredUnavailableItems }}
                                </strong>
                                item wajib yang belum memiliki varian aktif
                                atau stok yang mencukupi.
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
                                item opsional yang belum tersedia.
                                Seluruh item wajib tetap siap.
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
                                Paket siap dilanjutkan ke checkout.
                            </strong>

                            <div class="small mt-1">
                                Pilih varian item dan lengkapi seluruh
                                informasi pemesanan.
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <form
            id="bundleCheckoutForm"
            action="{{ route(
                'checkout.bundle.store',
                $bundle->id
            ) }}"
            method="POST"
        >
            @csrf
            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

            <input
                type="hidden"
                name="butuh_rias"
                value="{{ $butuhRiasValue }}"
            >

            <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="card-body p-4">
                    <label for="quantity" class="form-label fw-bold text-brand-dark">
                        Jumlah Paket <span class="text-danger">*</span>
                    </label>
                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        max="99"
                        value="{{ old('quantity', $recommendationInput['jumlah'] ?? 1) }}"
                        class="form-control rounded-pill @error('quantity') is-invalid @enderror"
                        required
                    >
                    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-soft">Harga dan kebutuhan stok dihitung ulang oleh server.</small>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                {{-- KOLOM FORM --}}
                <div class="col-lg-7">
                    {{-- LANGKAH CHECKOUT --}}
                    <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                        <div class="card-body p-4">
                            <div class="row g-3 text-center">
                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <span class="badge bg-brand rounded-circle mb-2">
                                            1
                                        </span>

                                        <small class="d-block text-brand-dark fw-bold">
                                            Data Customer
                                        </small>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <span class="badge bg-brand rounded-circle mb-2">
                                            2
                                        </span>

                                        <small class="d-block text-brand-dark fw-bold">
                                            Jadwal
                                        </small>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <span class="badge bg-brand rounded-circle mb-2">
                                            3
                                        </span>

                                        <small class="d-block text-brand-dark fw-bold">
                                            Pilih Varian
                                        </small>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <span class="badge bg-brand rounded-circle mb-2">
                                            4
                                        </span>

                                        <small class="d-block text-brand-dark fw-bold">
                                            Persetujuan
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- DATA CUSTOMER --}}
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Langkah 1
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Informasi Customer
                            </h3>

                            <p class="text-soft mb-4">
                                Data ini digunakan untuk konfirmasi pesanan
                                dan pelacakan status pemesanan.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label
                                        for="fullname"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Nama Lengkap
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="fullname"
                                        id="fullname"
                                        value="{{ old('fullname', auth()->user()?->fullname) }}"
                                        maxlength="255"
                                        class="form-control rounded-pill py-3 @error('fullname') is-invalid @enderror"
                                        placeholder="Masukkan nama lengkap"
                                        autocomplete="name"
                                        required
                                    >

                                    @error('fullname')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="phone"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Nomor WhatsApp
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="tel"
                                        name="phone"
                                        id="phone"
                                        value="{{ old('phone', auth()->user()?->phone) }}"
                                        maxlength="20"
                                        inputmode="tel"
                                        class="form-control rounded-pill py-3 @error('phone') is-invalid @enderror"
                                        placeholder="Contoh: 08123456789"
                                        autocomplete="tel"
                                        required
                                    >

                                    @error('phone')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small class="text-soft d-block mt-2">
                                        Gunakan nomor aktif yang dapat menerima WhatsApp.
                                    </small>
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="email"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Email
                                    </label>

                                    <input
                                        type="email"
                                        name="email"
                                        id="email"
                                        value="{{ old('email', auth()->user()?->email) }}"
                                        maxlength="255"
                                        class="form-control rounded-pill py-3 @error('email') is-invalid @enderror"
                                        placeholder="nama@email.com"
                                        autocomplete="email"
                                    >

                                    @error('email')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="gender"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Gender
                                    </label>

                                    <select
                                        name="gender"
                                        id="gender"
                                        class="form-select rounded-pill py-3 @error('gender') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih gender
                                        </option>
                                        @foreach(($formOptions['gender'] ?? []) as $option)
                                            <option value="{{ $option }}" {{ $selectedGender === $option ? 'selected' : '' }}>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('gender')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label
                                        for="address"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Alamat
                                    </label>

                                    <textarea
                                        name="address"
                                        id="address"
                                        rows="3"
                                        maxlength="1000"
                                        class="form-control rounded-brand @error('address') is-invalid @enderror"
                                        placeholder="Masukkan alamat lengkap"
                                        autocomplete="street-address"
                                    >{{ old('address', $recommendationInput['lokasi_acara'] ?? auth()->user()?->address) }}</textarea>

                                    @error('address')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- JADWAL --}}
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Langkah 2
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Data Acara dan Jadwal Pesanan
                            </h3>

                            <p class="text-soft mb-4">
                                Tanggal acara harus berada di antara
                                tanggal mulai dan selesai sewa.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label
                                        for="jenis_acara"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Jenis Acara
                                    </label>

                                    <select name="jenis_acara" id="jenis_acara"
                                            class="form-select rounded-pill py-3 @error('jenis_acara') is-invalid @enderror" required>
                                        <option value="">Pilih jenis acara</option>
                                        @foreach(($formOptions['jenisAcara'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected(old('jenis_acara', $recommendationInput['jenis_acara'] ?? $bundle->jenis_acara) === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('jenis_acara')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="kategori_adat"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Kategori Adat
                                    </label>

                                    <select name="kategori_adat" id="kategori_adat"
                                            class="form-select rounded-pill py-3 @error('kategori_adat') is-invalid @enderror">
                                        <option value="">Pilih kategori adat</option>
                                        @foreach(($formOptions['kategoriAdat'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected(old('kategori_adat', $recommendationInput['kategori_adat'] ?? $bundle->kategori_adat ?? 'Tidak Ada') === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('kategori_adat')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="budget"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Kategori Budget
                                    </label>

                                    <select
                                        name="budget"
                                        id="budget"
                                        class="form-select rounded-pill py-3 @error('budget') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih kategori budget
                                        </option>
                                        @foreach(($formOptions['budget'] ?? []) as $option)
                                            <option value="{{ $option }}" {{ $selectedBudget === $option ? 'selected' : '' }}>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('budget')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label
                                        for="bundle_makeup_status"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Layanan Rias dalam Paket
                                    </label>

                                    <select
                                        id="bundle_makeup_status"
                                        class="form-select rounded-pill py-3"
                                        disabled
                                    >
                                        <option selected>
                                            {{ $bundleIncludesMakeupService
                                                ? 'Ya, paket termasuk layanan rias'
                                                : 'Tidak termasuk layanan rias' }}
                                        </option>
                                    </select>

                                    <small class="text-soft d-block mt-2">
                                        Nilai mengikuti komposisi paket dan
                                        tidak mengubah isi bundle.
                                    </small>
                                </div>

                                <div class="{{ $bundleIncludesRentalItems ? 'col-md-4' : 'col-12' }}">
                                    <label
                                        for="event_date"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Tanggal Acara
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="date"
                                        name="event_date"
                                        id="event_date"
                                        value="{{ $eventDateValue }}"
                                        min="{{ $todayDate }}"
                                        class="form-control rounded-pill py-3 @error('event_date') is-invalid @enderror"
                                        required
                                    >

                                    @error('event_date')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                @if($bundleIncludesRentalItems)
                                    <div class="col-md-4">
                                        <label
                                            for="rental_start"
                                            class="form-label fw-bold text-brand-dark"
                                        >
                                            Mulai Sewa Barang
                                            <span class="text-danger">*</span>
                                        </label>

                                        <input
                                            type="date"
                                            name="rental_start"
                                            id="rental_start"
                                            value="{{ $rentalStartValue }}"
                                            min="{{ $todayDate }}"
                                            class="form-control rounded-pill py-3 @error('rental_start') is-invalid @enderror"
                                            required
                                        >

                                        @error('rental_start')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>

                                    <div class="col-md-4">
                                        <label
                                            for="rental_end"
                                            class="form-label fw-bold text-brand-dark"
                                        >
                                            Selesai Sewa Barang
                                            <span class="text-danger">*</span>
                                        </label>

                                        <input
                                            type="date"
                                            name="rental_end"
                                            id="rental_end"
                                            value="{{ $rentalEndValue }}"
                                            min="{{ $todayDate }}"
                                            class="form-control rounded-pill py-3 @error('rental_end') is-invalid @enderror"
                                            required
                                        >

                                        @error('rental_end')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>
                                @endif

                                @if($bundleIncludesMakeupService)
                                    <div class="col-md-6">
                                        <label
                                            for="service_date"
                                            class="form-label fw-bold text-brand-dark"
                                        >
                                            Tanggal Rias
                                            <span class="text-danger">*</span>
                                        </label>

                                        <input
                                            type="date"
                                            name="service_date"
                                            id="service_date"
                                            value="{{ $serviceDateValue }}"
                                            min="{{ $todayDate }}"
                                            class="form-control rounded-pill py-3 @error('service_date') is-invalid @enderror"
                                            required
                                        >

                                        @error('service_date')
                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="service_time" class="form-label fw-bold text-brand-dark">
                                            Jam Mulai Rias <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="time"
                                            name="service_time"
                                            id="service_time"
                                            value="{{ $serviceTimeValue }}"
                                            class="form-control rounded-pill py-3 @error('service_time') is-invalid @enderror"
                                            required
                                        >
                                        @error('service_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="service_people_count" class="form-label fw-bold text-brand-dark">
                                            Jumlah Orang yang Dirias <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            name="service_people_count"
                                            id="service_people_count"
                                            value="{{ $servicePeopleValue }}"
                                            min="1"
                                            max="100"
                                            class="form-control rounded-pill py-3 @error('service_people_count') is-invalid @enderror"
                                            required
                                        >
                                        @error('service_people_count')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="service_location_type" class="form-label fw-bold text-brand-dark">
                                            Lokasi Rias <span class="text-danger">*</span>
                                        </label>
                                        <select
                                            name="service_location_type"
                                            id="service_location_type"
                                            class="form-select rounded-pill py-3 @error('service_location_type') is-invalid @enderror"
                                            required
                                        >
                                            @foreach(\App\Support\MakeupServiceOptions::locationTypes() as $value => $label)
                                                <option value="{{ $value }}" @selected($serviceLocationTypeValue === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('service_location_type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div
                                        class="col-12 {{ $serviceLocationTypeValue === \App\Support\MakeupServiceOptions::LOCATION_CUSTOMER ? '' : 'd-none' }}"
                                        id="serviceLocationAddressWrapper"
                                    >
                                        <label for="service_location_address" class="form-label fw-bold text-brand-dark">
                                            Alamat Lokasi Rias <span class="text-danger">*</span>
                                        </label>
                                        <textarea
                                            name="service_location_address"
                                            id="service_location_address"
                                            rows="3"
                                            class="form-control rounded-brand @error('service_location_address') is-invalid @enderror"
                                            placeholder="Tuliskan alamat lengkap tempat layanan rias"
                                        >{{ $serviceLocationAddressValue }}</textarea>
                                        @error('service_location_address')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @else
                                    <input type="hidden" name="service_date" value="">
                                @endif

                                <div class="{{ $bundleIncludesMakeupService ? 'col-md-6' : 'col-12' }}">
                                    <label
                                        for="payment_method"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Metode Pembayaran
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="payment_method"
                                        id="payment_method"
                                        class="form-select rounded-pill py-3 @error('payment_method') is-invalid @enderror"
                                        required
                                    >
                                        <option
                                            value="tunai"
                                            {{ $selectedPaymentMethod === 'tunai'
                                                ? 'selected'
                                                : '' }}
                                        >
                                            Tunai / Cash
                                        </option>

                                        <option
                                            value="qris"
                                            {{ $selectedPaymentMethod === 'qris'
                                                ? 'selected'
                                                : '' }}
                                        >
                                            QRIS Midtrans
                                        </option>
                                    </select>

                                    @error('payment_method')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small
                                        id="paymentMethodHelp"
                                        class="text-soft d-block mt-2"
                                    >
                                        Pembayaran tunai akan dikonfirmasi oleh admin.
                                    </small>
                                </div>

                                <div class="col-12">
                                    <label
                                        for="notes"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Catatan Pesanan
                                    </label>

                                    <textarea
                                        name="notes"
                                        id="notes"
                                        rows="3"
                                        maxlength="2000"
                                        class="form-control rounded-brand @error('notes') is-invalid @enderror"
                                        placeholder="Tuliskan permintaan khusus jika ada"
                                    >{{ old('notes', $recommendationInput['catatan_customer'] ?? '') }}</textarea>

                                    @error('notes')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>

                            <div
                                id="dateValidationAlert"
                                class="alert alert-danger rounded-brand mt-4 d-none"
                                role="alert"
                            >
                                <i class="fa fa-calendar-xmark me-2"></i>

                                <span id="dateValidationMessage">
                                    Periksa kembali tanggal pemesanan.
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- VARIAN --}}
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        Langkah 3
                                    </span>

                                    <h3 class="fw-bold text-brand-dark mb-2">
                                        Pilih Varian Item Paket
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Pilih ukuran atau warna untuk setiap
                                        item fisik yang tersedia.
                                    </p>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $totalAvailableVariantItems }}
                                    item siap dipilih
                                </span>
                            </div>

                            @if($bundleRows->isNotEmpty())
                                <div class="vstack gap-3 qs-stagger">
                                    @foreach($bundleRows as $row)
                                        @php
                                            $bundleItem =
                                                $row['bundle_item'];

                                            $item =
                                                $row['item'];

                                            $quantity =
                                                $row['quantity'];

                                            $isRequired =
                                                $row['is_required'];

                                            $isService =
                                                $row['is_service'];

                                            $itemAvailable =
                                                $row['is_available'];

                                            $availableVariants =
                                                $row['available_variants'];

                                            $itemImage =
                                                $row['image'];

                                            $categoryName =
                                                $row['category_name'];

                                            $itemTypeLabel =
                                                $row['type_label'];
                                        @endphp

                                        <div class="bundle-item-box">
                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-5">
                                                    <div class="d-flex gap-3 align-items-center">
                                                        <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                            <img
                                                                src="{{ $itemImage }}"
                                                                alt="{{ $item
                                                                    ? ($item->name ?? 'Item Paket')
                                                                    : 'Item tidak ditemukan' }}"
                                                                width="88"
                                                                height="88"
                                                                class="object-fit-cover"
                                                                loading="lazy"
                                                                onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                                                            >
                                                        </div>

                                                        <div class="flex-grow-1">
                                                            <h6 class="fw-bold text-brand-dark mb-1">
                                                                {{ $item
                                                                    ? ($item->name ?? 'Item Paket')
                                                                    : 'Item tidak ditemukan' }}
                                                            </h6>

                                                            <div class="d-flex flex-wrap gap-1">
                                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                    Qty
                                                                    {{ $quantity }}
                                                                </span>

                                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                    {{ $categoryName }}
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

                                                            <small class="text-soft d-block mt-2">
                                                                {{ $itemTypeLabel }}
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-7">
                                                    @if(!$item)
                                                        <div class="alert alert-danger rounded-brand mb-0">
                                                            <strong>
                                                                Item tidak ditemukan.
                                                            </strong>

                                                            <div class="small mt-1">
                                                                Admin perlu memeriksa relasi
                                                                item pada paket.
                                                            </div>
                                                        </div>
                                                    @elseif($isService)
                                                        <div class="alert alert-info rounded-brand mb-0">
                                                            <i class="fa fa-wand-magic-sparkles me-2"></i>

                                                            <strong>
                                                                Layanan rias
                                                            </strong>

                                                            <div class="small mt-1">
                                                                Tidak membutuhkan pilihan varian.
                                                                Jadwal layanan diperiksa oleh admin.
                                                            </div>
                                                        </div>
                                                    @elseif($availableVariants->isNotEmpty())
                                                        <label
                                                            for="bundle_variant_{{ $item->id }}"
                                                            class="form-label fw-bold text-brand-dark"
                                                        >
                                                            Pilih Varian
                                                            <span class="text-danger">*</span>
                                                        </label>

                                                        <select
                                                            name="bundle_variants[{{ $item->id }}]"
                                                            id="bundle_variant_{{ $item->id }}"
                                                            class="form-select rounded-pill py-3 @error("bundle_variants.{$item->id}") is-invalid @enderror"
                                                            required
                                                        >
                                                            <option value="">
                                                                Pilih ukuran atau warna
                                                            </option>

                                                            @foreach($availableVariants as $variant)
                                                                @php
                                                                    $variantStock =
                                                                        $variant->available_stock
                                                                        ?? $variant->stock
                                                                        ?? 0;
                                                                @endphp

                                                                <option
                                                                    value="{{ $variant->id }}"
                                                                    {{ (string) old(
                                                                        "bundle_variants.{$item->id}"
                                                                    ) === (string) $variant->id
                                                                        ? 'selected'
                                                                        : '' }}
                                                                >
                                                                    {{ $variant->size
                                                                        ?? 'Ukuran -' }}

                                                                    @if(!empty($variant->color))
                                                                        /
                                                                        {{ $variant->color }}
                                                                    @endif

                                                                    • Stok
                                                                    {{ $variantStock }}

                                                                    @if(!empty($variant->daily_price))
                                                                        •
                                                                        {{ $formatPrice(
                                                                            $variant->daily_price
                                                                        ) }}
                                                                        /3 hari
                                                                    @endif
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        @error("bundle_variants.{$item->id}")
                                                            <div class="invalid-feedback">
                                                                {{ $message }}
                                                            </div>
                                                        @enderror

                                                        <small class="text-soft d-block mt-2">
                                                            Stok akan diperiksa kembali
                                                            berdasarkan jadwal sewa.
                                                        </small>
                                                    @else
                                                        <div class="alert {{ $isRequired ? 'alert-danger' : 'alert-warning' }} rounded-brand mb-0">
                                                            <strong>
                                                                {{ $isRequired
                                                                    ? 'Varian wajib belum tersedia.'
                                                                    : 'Item opsional belum tersedia.' }}
                                                            </strong>

                                                            <div class="small mt-1">
                                                                Tidak ada varian aktif dengan
                                                                stok minimal
                                                                {{ $quantity }}
                                                                unit.
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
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

                    {{-- KETENTUAN PESANAN --}}
                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Langkah 4
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Persetujuan Ketentuan Pesanan
                            </h3>

                            <p class="text-soft mb-4">
                                Baca ketentuan barang sewaan dan jasa rias sebelum membuat
                                pesanan paket.
                            </p>

                            @if($rentalTermsList->isNotEmpty())
                                <div
                                    class="accordion"
                                    id="rentalTermsAccordionBundle"
                                >
                                    @foreach($rentalTermsList as $index => $term)
                                        @php
                                            $termTitle =
                                                $term['title']
                                                ?? 'Aturan Sewa';

                                            $termDescription =
                                                $term['description']
                                                ?? '-';
                                        @endphp

                                        <div class="accordion-item border-cream rounded-brand overflow-hidden mb-3">
                                            <h2
                                                class="accordion-header"
                                                id="rentalTermBundleHeading{{ $index }}"
                                            >
                                                <button
                                                    class="accordion-button collapsed bg-white fw-bold text-brand-dark"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rentalTermBundleCollapse{{ $index }}"
                                                    aria-expanded="false"
                                                    aria-controls="rentalTermBundleCollapse{{ $index }}"
                                                >
                                                    {{ $index + 1 }}.
                                                    {{ $termTitle }}
                                                </button>
                                            </h2>

                                            <div
                                                id="rentalTermBundleCollapse{{ $index }}"
                                                class="accordion-collapse collapse"
                                                aria-labelledby="rentalTermBundleHeading{{ $index }}"
                                                data-bs-parent="#rentalTermsAccordionBundle"
                                            >
                                                <div class="accordion-body text-soft">
                                                    {{ $termDescription }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-warning rounded-brand">
                                    Ketentuan pesanan belum tersedia.
                                </div>
                            @endif

                            <div class="border-cream bg-cream-soft rounded-brand p-3 mt-3">
                                <div class="form-check">
                                    <input
                                        class="form-check-input @error('agree_terms') is-invalid @enderror"
                                        type="checkbox"
                                        name="agree_terms"
                                        value="1"
                                        id="agreeTermsBundle"
                                        {{ old('agree_terms')
                                            ? 'checked'
                                            : '' }}
                                        required
                                    >

                                    <label
                                        class="form-check-label"
                                        for="agreeTermsBundle"
                                    >
                                        {{ $rentalTermsService->snapshot()['accepted_label'] }}
                                    </label>

                                    @error('agree_terms')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SIDEBAR --}}
                <div class="col-lg-5">
                    <div class="sticky-summary">
                        {{-- RINGKASAN --}}
                        <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                            <div class="card-body p-4 p-lg-5">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2">
                                        Ringkasan Paket
                                    </span>

                                    <span class="badge {{ $checkoutStatusClass }} rounded-pill px-3 py-2">
                                        {{ $checkoutStatusLabel }}
                                    </span>
                                </div>

                                <h3 class="fw-bold text-brand-dark mb-3">
                                    {{ $bundle->bundle_name
                                        ?? 'Paket Quin Salon' }}
                                </h3>

                                <p class="text-soft mb-4">
                                    {{ \Illuminate\Support\Str::limit(
                                        $bundle->description
                                            ?: 'Paket bundling Quin Salon.',
                                        110
                                    ) }}
                                </p>

                                <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                                    <small class="text-white-muted d-block mb-1">
                                        Total harga paket
                                    </small>

                                    <div class="display-6 fw-bold mb-0">
                                        {{ $formatPrice($quote['grand_total'] ?? $bundlePrice + ($bundle->deposit ?? 0)) }}
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Harga dasar paket</span>
                                    <strong class="text-brand-dark">{{ $formatPrice($bundlePrice) }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Deposit</span>
                                    <strong class="text-brand-dark">{{ $formatPrice($quote['deposit_total'] ?? $bundle->deposit ?? 0) }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Durasi</span>
                                    <strong class="text-brand-dark">
                                        {{ $quote['rental_days'] ?? '-' }} hari
                                    </strong>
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
                                        Item wajib
                                    </span>

                                    <strong class="text-brand-dark">
                                        {{ $totalRequiredItems }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">
                                        Item opsional
                                    </span>

                                    <strong class="text-brand-dark">
                                        {{ $totalOptionalItems }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">
                                        Item fisik tersedia
                                    </span>

                                    <strong class="{{ $totalAvailableVariantItems === $totalVariantItems
                                        ? 'text-success'
                                        : 'text-warning' }}">
                                        {{ $totalAvailableVariantItems }}
                                        /
                                        {{ $totalVariantItems }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">
                                        Layanan
                                    </span>

                                    <strong class="text-brand-dark">
                                        {{ $totalServiceItems }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3">
                                    <span class="text-soft">
                                        Item wajib bermasalah
                                    </span>

                                    <strong class="{{ $requiredUnavailableItems > 0
                                        ? 'text-danger'
                                        : 'text-success' }}">
                                        {{ $requiredUnavailableItems }}
                                    </strong>
                                </div>

                                @if($cannotCheckout)
                                    <div class="alert alert-warning rounded-brand mt-4">
                                        <small>
                                            Pesanan belum dapat dibuat karena
                                            paket tidak aktif, isi paket kosong,
                                            atau terdapat item wajib yang belum
                                            tersedia.
                                        </small>
                                    </div>
                                @else
                                    <div class="alert bg-cream-soft border-cream rounded-brand mt-4">
                                        <small class="text-soft">
                                            QRIS akan diarahkan ke pembayaran
                                            Midtrans. Pembayaran tunai akan
                                            dikonfirmasi oleh admin.
                                        </small>
                                    </div>
                                @endif

                                <button
                                    type="submit"
                                    id="bundleCheckoutSubmit"
                                    class="btn btn-brand rounded-pill w-100 py-3"
                                    {{ $cannotCheckout
                                        ? 'disabled'
                                        : '' }}
                                >
                                    <i
                                        id="bundleCheckoutSubmitIcon"
                                        class="fa fa-check-circle me-2"
                                    ></i>

                                    <span id="bundleCheckoutSubmitText">
                                        Buat Pesanan Paket
                                    </span>
                                </button>

                                <a
                                    href="{{ route(
                                        'bundle.show',
                                        $bundle->id
                                    ) }}"
                                    class="btn btn-brand-outline rounded-pill w-100 py-3 mt-2"
                                >
                                    <i class="fa fa-arrow-left me-2"></i>
                                    Kembali ke Detail
                                </a>

                                @if($contactData)
                                    <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0 text-center">
                                        <small class="text-soft">
                                            Butuh bantuan?

                                            <a
                                                href="{{ $contactData->whatsapp_url ?? '#' }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="fw-bold text-brand text-decoration-none"
                                            >
                                                Hubungi
                                                {{ $contactData->contact_name
                                                    ?? 'Admin Quin Salon' }}
                                            </a>
                                        </small>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- JADWAL PREVIEW --}}
                        <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Ringkasan Jadwal
                                </span>

                                @if($bundleIncludesRentalItems)
                                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                        <span class="text-soft">
                                            Mulai sewa barang
                                        </span>

                                        <strong
                                            class="text-brand-dark text-end"
                                            id="bundleStartPreview"
                                        >
                                            {{ $rentalStartValue ?: '-' }}
                                        </strong>
                                    </div>
                                @endif

                                <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                    <span class="text-soft">
                                        Tanggal acara
                                    </span>

                                    <strong
                                        class="text-brand-dark text-end"
                                        id="bundleEventPreview"
                                    >
                                        {{ $eventDateValue ?: '-' }}
                                    </strong>
                                </div>

                                @if($bundleIncludesRentalItems)
                                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                        <span class="text-soft">
                                            Selesai sewa barang
                                        </span>

                                        <strong
                                            class="text-brand-dark text-end"
                                            id="bundleEndPreview"
                                        >
                                            {{ $rentalEndValue ?: '-' }}
                                        </strong>
                                    </div>
                                @endif

                                @if($bundleIncludesMakeupService)
                                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                        <span class="text-soft">
                                            Jadwal rias
                                        </span>

                                        <strong
                                            class="text-brand-dark text-end"
                                            id="bundleMakeupPreview"
                                        >
                                            {{ $serviceDateValue ?: '-' }} · {{ $serviceTimeValue }} WIB
                                        </strong>
                                    </div>
                                    <div class="d-flex justify-content-between gap-3 py-2">
                                        <span class="text-soft">Kebutuhan layanan</span>
                                        <strong class="text-brand-dark text-end" id="bundleServiceDetailPreview">
                                            {{ $servicePeopleValue }} orang ·
                                            {{ \App\Support\MakeupServiceOptions::locationLabel($serviceLocationTypeValue) }}
                                        </strong>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkoutForm = document.getElementById(
        'bundleCheckoutForm'
    );

    const eventDateInput = document.getElementById(
        'event_date'
    );

    const rentalStartInput = document.getElementById(
        'rental_start'
    );

    const rentalEndInput = document.getElementById(
        'rental_end'
    );

    const serviceDateInput = document.getElementById(
        'service_date'
    );
    const serviceTimeInput = document.getElementById('service_time');
    const servicePeopleInput = document.getElementById('service_people_count');
    const serviceLocationInput = document.getElementById('service_location_type');
    const serviceLocationAddress = document.getElementById('service_location_address');
    const serviceLocationAddressWrapper = document.getElementById('serviceLocationAddressWrapper');

    const eventTypeInput = document.getElementById('jenis_acara');
    const adatInput = document.getElementById('kategori_adat');
    const kategoriAdatRelevantEvents = @json(
        $formOptions['kategoriAdatRelevantEvents'] ?? []
    );

    const paymentMethodInput = document.getElementById(
        'payment_method'
    );

    const paymentMethodHelp = document.getElementById(
        'paymentMethodHelp'
    );

    const dateValidationAlert = document.getElementById(
        'dateValidationAlert'
    );

    const dateValidationMessage = document.getElementById(
        'dateValidationMessage'
    );

    function syncAdatField() {
        if (!eventTypeInput || !adatInput) {
            return;
        }

        const relevant = kategoriAdatRelevantEvents.includes(
            eventTypeInput.value
        );
        adatInput.disabled = !relevant;
        adatInput.required = relevant;
        adatInput.closest('.col-md-6')?.classList.toggle('d-none', !relevant);

        if (!relevant) {
            adatInput.value = '';
        }
    }

    const eventPreview = document.getElementById(
        'bundleEventPreview'
    );

    const startPreview = document.getElementById(
        'bundleStartPreview'
    );

    const endPreview = document.getElementById(
        'bundleEndPreview'
    );

    const makeupPreview = document.getElementById(
        'bundleMakeupPreview'
    );
    const serviceDetailPreview = document.getElementById(
        'bundleServiceDetailPreview'
    );

    const submitButton = document.getElementById(
        'bundleCheckoutSubmit'
    );

    const submitText = document.getElementById(
        'bundleCheckoutSubmitText'
    );

    const submitIcon = document.getElementById(
        'bundleCheckoutSubmitIcon'
    );

    const todayDate = @json($todayDate);

    function formatDate(dateValue) {
        if (!dateValue) {
            return '-';
        }

        const dateParts = dateValue.split('-');

        if (dateParts.length !== 3) {
            return dateValue;
        }

        const date = new Date(
            Number(dateParts[0]),
            Number(dateParts[1]) - 1,
            Number(dateParts[2])
        );

        return new Intl.DateTimeFormat(
            'id-ID',
            {
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }
        ).format(date);
    }

    function setPreview(element, value) {
        if (!element) {
            return;
        }

        element.textContent = formatDate(value);
    }

    function showDateError(message) {
        if (
            !dateValidationAlert
            || !dateValidationMessage
        ) {
            return;
        }

        if (message) {
            dateValidationMessage.textContent = message;

            dateValidationAlert.classList.remove(
                'd-none'
            );
        } else {
            dateValidationMessage.textContent = '';

            dateValidationAlert.classList.add(
                'd-none'
            );
        }
    }

    function clearDateValidity() {
        [
            eventDateInput,
            rentalStartInput,
            rentalEndInput,
            serviceDateInput
        ].forEach(function (input) {
            if (input) {
                input.setCustomValidity('');
            }
        });
    }

    function validateBundleDates() {
        clearDateValidity();

        const startDate = rentalStartInput
            ? rentalStartInput.value
            : '';

        const eventDate = eventDateInput
            ? eventDateInput.value
            : '';

        const endDate = rentalEndInput
            ? rentalEndInput.value
            : '';

        const serviceDate = serviceDateInput
            ? serviceDateInput.value
            : '';

        let errorMessage = '';

        if (rentalEndInput) {
            rentalEndInput.min =
                startDate || todayDate;
        }

        if (eventDateInput) {
            eventDateInput.min =
                startDate || todayDate;

            if (endDate) {
                eventDateInput.max = endDate;
            } else {
                eventDateInput.removeAttribute(
                    'max'
                );
            }
        }

        if (serviceDateInput) {
            serviceDateInput.min = todayDate;
        }

        if (
            startDate
            && endDate
            && endDate < startDate
        ) {
            errorMessage =
                'Tanggal selesai sewa tidak boleh lebih awal dari tanggal mulai sewa.';

            rentalEndInput.setCustomValidity(
                errorMessage
            );
        } else if (
            startDate
            && eventDate
            && eventDate < startDate
        ) {
            errorMessage =
                'Tanggal acara tidak boleh lebih awal dari tanggal mulai sewa.';

            eventDateInput.setCustomValidity(
                errorMessage
            );
        } else if (
            eventDate
            && endDate
            && eventDate > endDate
        ) {
            errorMessage =
                'Tanggal acara tidak boleh melewati tanggal selesai sewa.';

            eventDateInput.setCustomValidity(
                errorMessage
            );
        }

        showDateError(errorMessage);

        setPreview(
            startPreview,
            startDate
        );

        setPreview(
            eventPreview,
            eventDate
        );

        setPreview(
            endPreview,
            endDate
        );

        if (makeupPreview) {
            const serviceTime = serviceTimeInput?.value || '-';
            makeupPreview.textContent = serviceDate
                ? `${formatDate(serviceDate)} · ${serviceTime} WIB`
                : '-';
        }

        return errorMessage === '';
    }

    function syncServiceLocation() {
        if (!serviceLocationInput || !serviceLocationAddressWrapper) {
            return;
        }

        const atCustomer = serviceLocationInput.value ===
            @json(\App\Support\MakeupServiceOptions::LOCATION_CUSTOMER);
        serviceLocationAddressWrapper.classList.toggle('d-none', !atCustomer);

        if (serviceLocationAddress) {
            serviceLocationAddress.required = atCustomer;
            if (!atCustomer) {
                serviceLocationAddress.value = '';
            }
        }

        if (serviceDetailPreview) {
            const selectedLabel = serviceLocationInput
                .options[serviceLocationInput.selectedIndex]?.text || '-';
            serviceDetailPreview.textContent =
                `${servicePeopleInput?.value || 1} orang · ${selectedLabel}`;
        }
    }

    function updatePaymentHelp() {
        if (
            !paymentMethodInput
            || !paymentMethodHelp
        ) {
            return;
        }

        if (
            paymentMethodInput.value === 'qris'
        ) {
            paymentMethodHelp.textContent =
                'Setelah pesanan dibuat, Anda akan diarahkan ke pembayaran QRIS Midtrans.';
        } else {
            paymentMethodHelp.textContent =
                'Pembayaran tunai akan dikonfirmasi oleh admin Quin Salon.';
        }
    }

    [
        eventDateInput,
        rentalStartInput,
        rentalEndInput,
        serviceDateInput,
        serviceTimeInput
    ].forEach(function (input) {
        if (!input) {
            return;
        }

        input.addEventListener(
            'change',
            validateBundleDates
        );

        input.addEventListener(
            'input',
            validateBundleDates
        );
    });

    if (paymentMethodInput) {
        paymentMethodInput.addEventListener(
            'change',
            updatePaymentHelp
        );
    }

    servicePeopleInput?.addEventListener('input', syncServiceLocation);
    serviceLocationInput?.addEventListener('change', syncServiceLocation);

    eventTypeInput?.addEventListener('change', syncAdatField);

    if (checkoutForm) {
        checkoutForm.addEventListener(
            'submit',
            function (event) {
                const datesValid =
                    validateBundleDates();

                if (
                    !datesValid
                    || !checkoutForm.checkValidity()
                ) {
                    event.preventDefault();
                    event.stopPropagation();

                    const firstInvalid =
                        checkoutForm.querySelector(
                            ':invalid'
                        );

                    if (firstInvalid) {
                        firstInvalid.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });

                        window.setTimeout(
                            function () {
                                firstInvalid.focus();
                            },
                            400
                        );
                    }

                    return;
                }

                if (submitButton) {
                    submitButton.disabled = true;
                }

                if (submitText) {
                    submitText.textContent =
                        'Membuat Pesanan...';
                }

                if (submitIcon) {
                    submitIcon.className =
                        'fa fa-spinner fa-spin me-2';
                }
            }
        );
    }

    syncServiceLocation();
    validateBundleDates();
    updatePaymentHelp();
    syncAdatField();
});
</script>
@endsection
