@extends('customer.layouts.master')

@section('title', 'Hasil Rekomendasi - Quin Salon')

@section('content')
@php
    /**
     * Data utama dikirim oleh:
     * RecommendationController::recommend()
     * dan RuleBasedRecommendationService::findRecommendation()
     */
    $criteria = is_array($criteria ?? null)
        ? $criteria
        : [];

    $bundle = $bundle ?? null;
    $customBundle = $customBundle ?? null;
    $selectedRule = $selectedRule ?? null;

    $alternativeBundles = collect(
        $alternativeBundles ?? []
    );

    $availabilitySummary = is_array(
        $availabilitySummary ?? null
    )
        ? $availabilitySummary
        : [];

    $matchType = $matchType ?? null;
    $matchScore = $matchScore ?? null;

    $matchedRuleCount = (int) (
        $matchedRuleCount ?? 0
    );

    $unavailableRuleCount = (int) (
        $unavailableRuleCount ?? 0
    );

    /**
     * Bundle biasa digunakan apabila rule utama ditemukan.
     * Custom bundle digunakan apabila rule ELSE/default terpilih.
     */
    $displayBundle = $bundle ?: $customBundle;

    $isCustomFallback =
        $matchType === 'custom_fallback';

    $isRuleResult =
        $matchType === 'rule';

    $bundleItems = $displayBundle
        ? collect($displayBundle->bundleItems ?? [])
        : collect();

    $firstBundleItem = $bundleItems->first();

    $firstItem = $firstBundleItem
        ? ($firstBundleItem->item ?? null)
        : null;

    $heroImage = (
        $firstItem
        && !empty($firstItem->img)
    )
        ? asset(
            'img_item_upload/' . $firstItem->img
        )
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

    $criteriaLabels = [
        'jenis_acara' => 'Jenis Acara',
        'kategori_adat' => 'Kategori Adat',
        'gender' => 'Gender',
        'butuh_rias' => 'Kebutuhan Rias',
        'budget' => 'Budget',
    ];

    $totalBundleItems = (int) (
        $availabilitySummary['total_items']
        ?? $bundleItems->count()
    );

    $availableCount = (int) (
        $availabilitySummary['available_items']
        ?? 0
    );

    $unavailableCount = (int) (
        $availabilitySummary['unavailable_items']
        ?? max(
            0,
            $totalBundleItems - $availableCount
        )
    );

    $requiredUnavailableCount = (int) (
        $availabilitySummary['required_unavailable_items']
        ?? 0
    );

    $bundleIsAvailable = (bool) (
        $availabilitySummary['is_available']
        ?? false
    );

    /**
     * Paket custom tidak langsung diposisikan sebagai
     * checkout otomatis karena memerlukan verifikasi admin.
     */
    $canCheckout =
        $displayBundle
        && $bundleIsAvailable
        && !$isCustomFallback;

    if ($isRuleResult) {
        $matchLabel =
            'Rekomendasi Berdasarkan Rule';
    } elseif ($isCustomFallback) {
        $matchLabel =
            'Paket Custom dari Rule Default';
    } else {
        $matchLabel =
            'Belum Ada Rekomendasi';
    }

    if ($isCustomFallback) {
        $heroTitle =
            'Kebutuhan Anda Memerlukan Paket Custom';

        $heroDescription =
            'Belum ada rule utama yang secara khusus memenuhi seluruh kebutuhan. Sistem menggunakan rule default untuk menampilkan paket custom.';
    } elseif ($displayBundle) {
        $heroTitle =
            'Paket yang Sesuai Berhasil Ditemukan';

        $heroDescription =
            'Sistem mencocokkan kriteria Anda dengan rule aktif dan menemukan paket yang dapat dipertimbangkan.';
    } else {
        $heroTitle =
            'Paket Belum Dapat Ditemukan';

        $heroDescription =
            'Belum ada rule aktif dengan paket tersedia yang dapat menangani kriteria tersebut.';
    }
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-wand-magic-sparkles me-2"></i>

                        {{ $matchLabel }}
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        {{ $heroTitle }}
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        {{ $heroDescription }}
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a
                            href="#hasil-rekomendasi"
                            class="btn btn-brand rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-arrow-down me-2"></i>
                            Lihat Hasil
                        </a>

                        <a
                            href="{{ route('recommendation.index') }}"
                            class="btn btn-ghost-light rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-rotate-left me-2"></i>
                            Ubah Kriteria
                        </a>

                        @if($displayBundle)
                            <a
                                href="{{ route(
                                    'bundle.show',
                                    $displayBundle->id
                                ) }}"
                                class="btn btn-cream rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-circle-info me-2"></i>
                                Detail Paket
                            </a>
                        @else
                            <a
                                href="{{ route('catalog') }}"
                                class="btn btn-cream rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-shirt me-2"></i>
                                Lihat Katalog
                            </a>
                        @endif
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalBundleItems }}">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Item dalam paket
                                </small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $availableCount }}">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Item tersedia
                                </small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $alternativeBundles->count() }}">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Paket alternatif
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if($displayBundle)
                <div class="col-lg-5">
                    <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal qs-hover-lift">
                        <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                            <img
                                src="{{ $heroImage }}"
                                class="w-100 h-100 object-fit-cover"
                                alt="{{ $displayBundle->bundle_name }}"
                                onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                            >
                        </div>

                        <div class="card-body p-4 bg-white">
                            @if($isCustomFallback)
                                <span class="badge bg-warning text-dark rounded-pill px-3 py-2 mb-3">
                                    Perlu Konfirmasi Admin
                                </span>
                            @else
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Paket Direkomendasikan
                                </span>
                            @endif

                            <h4 class="fw-bold text-brand-dark mb-2">
                                {{ $displayBundle->bundle_name }}
                            </h4>

                            <p class="text-soft small mb-4">
                                {{ \Illuminate\Support\Str::limit(
                                    $displayBundle->description
                                        ?: 'Paket pilihan Quin Salon yang disusun untuk memenuhi kebutuhan acara.',
                                    130
                                ) }}
                            </p>

                            <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                                <small class="text-soft d-block mb-1">
                                    Harga paket
                                </small>

                                <div class="display-6 fw-bold text-brand">
                                    {{ $formatPrice(
                                        $displayBundle->price
                                    ) }}
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    href="{{ route(
                                        'bundle.show',
                                        $displayBundle->id
                                    ) }}"
                                    class="btn btn-brand rounded-pill px-4"
                                >
                                    Lihat Detail
                                </a>

                                @if($canCheckout)
                                    <a
                                        href="{{ route(
                                            'checkout.bundle.show',
                                            $displayBundle->id
                                        ) }}"
                                        class="btn btn-brand-outline rounded-pill px-4"
                                    >
                                        Checkout
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

<section
    id="hasil-rekomendasi"
    class="container-fluid py-5 section-cream"
>
    <div class="container py-lg-4">
        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Kriteria Customer
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-4">
                            Ringkasan Kebutuhan
                        </h3>

                        @foreach($criteriaLabels as $field => $label)
                            @php
                                $value = $criteria[$field] ?? '-';

                                if ($field === 'butuh_rias') {
                                    $value = (bool) $value
                                        ? 'Ya, membutuhkan rias'
                                        : 'Tidak membutuhkan rias';
                                }
                            @endphp

                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    {{ $label }}
                                </span>

                                <strong class="text-brand-dark text-end">
                                    {{ $value }}
                                </strong>
                            </div>
                        @endforeach

                        @if(!is_null($matchScore))
                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    Kondisi Rule Terisi
                                </span>

                                <strong class="text-brand-dark">
                                    {{ $matchScore }}
                                </strong>
                            </div>
                        @endif

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                            <div class="small text-soft">
                                <strong class="text-brand-dark">
                                    Cara membaca hasil:
                                </strong>

                                Sistem memilih rule paling spesifik yang
                                seluruh kondisinya sesuai dengan kriteria
                                customer. Kondisi kosong pada rule berlaku
                                sebagai wildcard.
                            </div>
                        </div>
                    </div>
                </div>

                @if($selectedRule)
                    <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Dasar Rekomendasi
                            </span>

                            <h5 class="fw-bold text-brand-dark mb-2">
                                {{ $selectedRule->rule_name
                                    ?: 'Rule Rekomendasi' }}
                            </h5>

                            @if($selectedRule->notes)
                                <p class="text-soft small mb-3">
                                    {{ $selectedRule->notes }}
                                </p>
                            @else
                                <p class="text-soft small mb-3">
                                    Rule ini memenuhi kriteria customer dan
                                    mengarah pada paket yang ditampilkan.
                                </p>
                            @endif

                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @if($selectedRule->jenis_acara)
                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                        Acara:
                                        {{ $selectedRule->jenis_acara }}
                                    </span>
                                @endif

                                @if($selectedRule->kategori_adat)
                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                        Adat:
                                        {{ $selectedRule->kategori_adat }}
                                    </span>
                                @endif

                                @if($selectedRule->gender)
                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                        Gender:
                                        {{ $selectedRule->gender }}
                                    </span>
                                @endif

                                @if(!is_null($selectedRule->butuh_rias))
                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                        Rias:
                                        {{ $selectedRule->butuh_rias
                                            ? 'Ya'
                                            : 'Tidak' }}
                                    </span>
                                @endif

                                @if($selectedRule->budget)
                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                        Budget:
                                        {{ $selectedRule->budget }}
                                    </span>
                                @endif
                            </div>

                            @if($selectedRule->rule_code)
                                <span class="badge bg-light text-brand-dark border rounded-pill px-3 py-2">
                                    {{ $selectedRule->rule_code }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Informasi Proses
                        </span>

                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                            <span class="text-soft small">
                                Rule yang cocok
                            </span>

                            <strong class="text-brand-dark">
                                {{ $matchedRuleCount }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                            <span class="text-soft small">
                                Rule dengan paket tidak tersedia
                            </span>

                            <strong class="text-brand-dark">
                                {{ $unavailableRuleCount }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-2">
                            <span class="text-soft small">
                                Alternatif tersedia
                            </span>

                            <strong class="text-brand-dark">
                                {{ $alternativeBundles->count() }}
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                @if($displayBundle)
                    @if($isCustomFallback)
                        <div class="alert alert-warning border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info fs-4 mt-1"></i>

                                <div>
                                    <strong>
                                        Hasil ini merupakan Paket Custom.
                                    </strong>

                                    <div class="small mt-1">
                                        Paket custom muncul karena tidak ada
                                        rule utama yang lebih spesifik.
                                        Silakan lihat rincian paket dan lakukan
                                        konfirmasi akhir kepada admin Quin Salon.
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        {{ $isCustomFallback
                                            ? 'Paket Custom'
                                            : 'Paket Direkomendasikan' }}
                                    </span>

                                    <h2 class="fw-bold text-brand-dark mb-2">
                                        {{ $displayBundle->bundle_name }}
                                    </h2>

                                    <p class="text-soft mb-0">
                                        {{ $displayBundle->description
                                            ?: 'Paket ini berisi kombinasi item dan layanan yang disediakan Quin Salon.' }}
                                    </p>
                                </div>

                                <div class="text-md-end">
                                    <small class="text-soft d-block mb-1">
                                        Harga paket
                                    </small>

                                    <div class="h3 fw-bold text-brand mb-0">
                                        {{ $formatPrice(
                                            $displayBundle->price
                                        ) }}
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">
                                            Total item
                                        </small>

                                        <strong class="text-brand-dark">
                                            {{ $totalBundleItems }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">
                                            Item tersedia
                                        </small>

                                        <strong class="text-success">
                                            {{ $availableCount }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">
                                            Tidak tersedia
                                        </small>

                                        <strong class="{{ $unavailableCount > 0
                                            ? 'text-warning'
                                            : 'text-success' }}">
                                            {{ $unavailableCount }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">
                                            Status paket
                                        </small>

                                        <strong class="{{ $bundleIsAvailable
                                            ? 'text-success'
                                            : 'text-danger' }}">
                                            {{ $bundleIsAvailable
                                                ? 'Tersedia'
                                                : 'Perlu konfirmasi' }}
                                        </strong>
                                    </div>
                                </div>
                            </div>

                            @if($requiredUnavailableCount > 0)
                                <div class="alert alert-warning rounded-brand">
                                    Terdapat
                                    <strong>
                                        {{ $requiredUnavailableCount }}
                                    </strong>
                                    item wajib yang belum tersedia. Paket tidak
                                    dapat langsung dilanjutkan ke checkout.
                                </div>
                            @endif

                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    href="{{ route(
                                        'bundle.show',
                                        $displayBundle->id
                                    ) }}"
                                    class="btn btn-brand rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-circle-info me-2"></i>
                                    Lihat Detail Paket
                                </a>

                                @if($canCheckout)
                                    <a
                                        href="{{ route(
                                            'checkout.bundle.show',
                                            $displayBundle->id
                                        ) }}"
                                        class="btn btn-brand-outline rounded-pill px-4 py-3"
                                    >
                                        <i class="fa fa-cart-shopping me-2"></i>
                                        Lanjut Checkout
                                    </a>
                                @endif

                                <a
                                    href="{{ route('recommendation.index') }}"
                                    class="btn btn-brand-outline rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-rotate-left me-2"></i>
                                    Ubah Kriteria
                                </a>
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
                                        Item dan Layanan dalam Paket
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Ukuran dan varian item fisik dipilih
                                        pada halaman detail atau checkout paket.
                                    </p>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $bundleItems->count() }} item
                                </span>
                            </div>

                            @if($bundleItems->isNotEmpty())
                                <div class="row g-3 qs-stagger">
                                    @foreach($bundleItems as $bundleItem)
                                        @php
                                            $item = $bundleItem->item ?? null;

                                            $requiredQuantity = max(
                                                1,
                                                (int) (
                                                    $bundleItem->quantity
                                                    ?? 1
                                                )
                                            );

                                            $itemVariants = $item
                                                ? collect(
                                                    $item->itemVariants
                                                    ?? []
                                                )
                                                : collect();

                                            $availableVariants = $itemVariants
                                                ->filter(
                                                    function ($variant) use ($requiredQuantity) {
                                                        if (!$variant) {
                                                            return false;
                                                        }

                                                        if (!(bool) $variant->is_active) {
                                                            return false;
                                                        }

                                                        $availableStock =
                                                            $variant->available_stock
                                                            ?? $variant->stock
                                                            ?? 0;

                                                        return (int) $availableStock
                                                            >= $requiredQuantity;
                                                    }
                                                )
                                                ->values();

                                            $itemType = $item
                                                ? strtolower(
                                                    trim(
                                                        (string) (
                                                            $item->item_type
                                                            ?? ''
                                                        )
                                                    )
                                                )
                                                : '';

                                            $isMakeupService = in_array(
                                                $itemType,
                                                [
                                                    'jasa_rias',
                                                    'jasa rias',
                                                    'service',
                                                    'jasa',
                                                ],
                                                true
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

                                            $isRequired = is_null(
                                                $bundleItem->is_required
                                                ?? null
                                            )
                                                ? true
                                                : (bool) $bundleItem->is_required;
                                        @endphp

                                        <div class="col-md-6">
                                            <div class="bundle-item-box h-100">
                                                <div class="d-flex gap-3">
                                                    <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                        <img
                                                            src="{{ $itemImage }}"
                                                            alt="{{ $item
                                                                ? ($item->name ?? 'Item Paket')
                                                                : 'Item Paket' }}"
                                                            width="82"
                                                            height="82"
                                                            class="object-fit-cover"
                                                            onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                                                        >
                                                    </div>

                                                    <div class="flex-grow-1">
                                                        <h6 class="fw-bold text-brand-dark mb-1">
                                                            {{ $item
                                                                ? ($item->name ?? 'Item Paket')
                                                                : 'Item tidak ditemukan' }}
                                                        </h6>

                                                        <p class="text-soft small mb-2">
                                                            @if($item)
                                                                {{ \Illuminate\Support\Str::limit(
                                                                    $item->description
                                                                        ?: 'Item atau layanan yang termasuk dalam paket.',
                                                                    70
                                                                ) }}
                                                            @else
                                                                Data item tidak tersedia.
                                                            @endif
                                                        </p>

                                                        <div class="d-flex flex-wrap gap-1">
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                Qty
                                                                {{ $requiredQuantity }}
                                                            </span>

                                                            @if($isMakeupService)
                                                                <span class="badge bg-info rounded-pill">
                                                                    Jasa rias
                                                                </span>
                                                            @elseif($availableVariants->isNotEmpty())
                                                                <span class="badge bg-success rounded-pill">
                                                                    {{ $availableVariants->count() }}
                                                                    varian tersedia
                                                                </span>
                                                            @else
                                                                <span class="badge bg-warning text-dark rounded-pill">
                                                                    Stok perlu dikonfirmasi
                                                                </span>
                                                            @endif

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

                                                        @if($isMakeupService)
                                                            <div class="small text-soft mt-2">
                                                                Jadwal layanan rias diperiksa
                                                                pada proses booking.
                                                            </div>
                                                        @elseif($availableVariants->isNotEmpty())
                                                            <div class="small text-soft mt-2">
                                                                Pilihan ukuran dan varian dilakukan
                                                                pada tahap berikutnya.
                                                            </div>
                                                        @endif
                                                    </div>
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
                @else
                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body text-center p-5">
                            <div class="empty-icon mb-3">
                                <i class="fa fa-face-frown-open"></i>
                            </div>

                            <h2 class="fw-bold text-brand-dark mb-3">
                                Rekomendasi Belum Tersedia
                            </h2>

                            <p class="text-soft mx-auto max-w-760 mb-4">
                                Sistem belum menemukan rule aktif dengan
                                paket yang tersedia untuk kriteria tersebut.
                                Silakan ubah kriteria atau lihat katalog.
                            </p>

                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                <a
                                    href="{{ route('recommendation.index') }}"
                                    class="btn btn-brand rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-rotate-left me-2"></i>
                                    Ubah Kriteria
                                </a>

                                <a
                                    href="{{ route('catalog') }}"
                                    class="btn btn-brand-outline rounded-pill px-4 py-3"
                                >
                                    <i class="fa fa-shirt me-2"></i>
                                    Lihat Katalog
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                @if($alternativeBundles->isNotEmpty())
                    <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Alternatif Paket
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Pilihan Lain yang Juga Memenuhi Rule
                            </h3>

                            <p class="text-soft mb-4">
                                Alternatif berasal dari rule lain yang masih
                                cocok dan memiliki paket tersedia.
                            </p>

                            <div class="row g-3 qs-stagger">
                                @foreach($alternativeBundles as $altBundle)
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <h6 class="fw-bold text-brand-dark mb-2">
                                                {{ $altBundle->bundle_name }}
                                            </h6>

                                            <p class="text-soft small mb-3">
                                                {{ \Illuminate\Support\Str::limit(
                                                    $altBundle->description
                                                        ?: 'Alternatif paket Quin Salon.',
                                                    85
                                                ) }}
                                            </p>

                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                                <strong class="text-brand">
                                                    {{ $formatPrice(
                                                        $altBundle->price
                                                    ) }}
                                                </strong>

                                                @if(!empty($altBundle->recommendation_score))
                                                    <span class="badge bg-white text-brand-dark border rounded-pill">
                                                        Kondisi
                                                        {{ $altBundle->recommendation_score }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="d-flex flex-wrap gap-2">
                                                <a
                                                    href="{{ route(
                                                        'bundle.show',
                                                        $altBundle->id
                                                    ) }}"
                                                    class="btn btn-sm btn-brand rounded-pill"
                                                >
                                                    Detail
                                                </a>

                                                <a
                                                    href="{{ route(
                                                        'checkout.bundle.show',
                                                        $altBundle->id
                                                    ) }}"
                                                    class="btn btn-sm btn-brand-outline rounded-pill"
                                                >
                                                    Checkout
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
