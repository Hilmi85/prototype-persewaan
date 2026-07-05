@extends('customer.layouts.master')

@section('title', 'Hasil Rekomendasi - Quin Salon')

@section('content')
@php
    $criteria = $criteria ?? [];
    $bundle = $bundle ?? null;
    $customBundle = $customBundle ?? null;
    $selectedRule = $selectedRule ?? null;
    $alternativeBundles = collect($alternativeBundles ?? []);
    $availabilitySummary = $availabilitySummary ?? null;
    $matchType = $matchType ?? ($selectedRule ? 'rule' : ($bundle ? 'bundle' : ($customBundle ? 'custom_fallback' : null)));
    $matchScore = $matchScore ?? null;

    $displayBundle = $bundle ?? $customBundle;
    $bundleItems = $displayBundle ? collect($displayBundle->bundleItems ?? []) : collect();

    $firstBundleItem = $bundleItems->first();
    $firstItem = $firstBundleItem ? $firstBundleItem->item : null;

    $heroImage = $firstItem && $firstItem->img
        ? asset('img_item_upload/' . $firstItem->img)
        : asset('img_item_upload/default.jpg');

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $criteriaLabels = [
        'jenis_acara' => 'Jenis Acara',
        'kategori_adat' => 'Kategori Adat',
        'gender' => 'Gender',
        'butuh_rias' => 'Butuh Rias',
        'budget' => 'Budget',
    ];

    $availableCount = $availabilitySummary['available_items'] ?? $bundleItems->filter(function ($bundleItem) {
        $item = $bundleItem->item ?? null;

        if (!$item) {
            return false;
        }

        if ($item->item_type === 'jasa_rias') {
            return true;
        }

        return $item->itemVariants
            ->where('is_active', true)
            ->where('available_stock', '>', 0)
            ->count() > 0;
    })->count();

    $totalBundleItems = $availabilitySummary['total_items'] ?? $bundleItems->count();

    $matchLabel = match ($matchType) {
        'rule' => 'Cocok Berdasarkan Rule',
        'bundle' => 'Cocok Berdasarkan Bundle',
        'custom_fallback' => 'Fallback Paket Custom',
        'emergency_fallback' => 'Fallback Bundle Aktif',
        default => 'Hasil Rekomendasi',
    };
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-wand-magic-sparkles me-2"></i>{{ $matchLabel }}
                    </span>

                    @if($displayBundle)
                        <h1 class="hero-title text-white fw-bold mb-4">
                            Paket yang Cocok Sudah Ditemukan
                        </h1>

                        <p class="hero-copy text-white-soft mb-4">
                            Sistem berhasil membaca kriteria Anda dan menampilkan paket yang paling relevan.
                            Silakan cek detail isi paket sebelum melanjutkan checkout.
                        </p>
                    @else
                        <h1 class="hero-title text-white fw-bold mb-4">
                            Belum Ada Paket yang Cocok
                        </h1>

                        <p class="hero-copy text-white-soft mb-4">
                            Sistem belum menemukan paket aktif sesuai kriteria. Silakan coba kriteria lain atau lihat katalog manual.
                        </p>
                    @endif

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#hasil-rekomendasi" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Lihat Hasil
                        </a>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-rotate-left me-2"></i>Coba Lagi
                        </a>

                        @if($displayBundle)
                            <a href="{{ route('bundle.show', $displayBundle->id) }}" class="btn btn-cream rounded-pill px-4 py-3">
                                <i class="fa fa-circle-info me-2"></i>Detail Paket
                            </a>
                        @else
                            <a href="{{ route('catalog') }}" class="btn btn-cream rounded-pill px-4 py-3">
                                <i class="fa fa-shirt me-2"></i>Lihat Katalog
                            </a>
                        @endif
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalBundleItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Item paket</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $availableCount }}">0</span>
                                </div>
                                <small class="text-white-muted">Item siap</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $alternativeBundles->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Alternatif</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if($displayBundle)
                <div class="col-lg-5">
                    <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal qs-hover-lift">
                        <div class="ratio ratio-4x3 bg-cream-soft qs-hover-zoom">
                            <img src="{{ $heroImage }}"
                                 class="w-100 h-100 object-fit-cover"
                                 alt="{{ $displayBundle->bundle_name }}"
                                 onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                        </div>

                        <div class="card-body p-4 bg-white">
                            <span class="badge {{ $matchType === 'rule' ? 'badge-soft-brand' : 'bg-warning text-dark' }} rounded-pill px-3 py-2 mb-3">
                                {{ $matchLabel }}
                            </span>

                            <h4 class="fw-bold text-brand-dark mb-2">
                                {{ $displayBundle->bundle_name }}
                            </h4>

                            <p class="text-soft small mb-4">
                                {{ \Illuminate\Support\Str::limit($displayBundle->description ?: 'Paket pilihan Quin Salon yang dapat disesuaikan dengan kebutuhan acara.', 120) }}
                            </p>

                            <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                                <small class="text-soft d-block mb-1">Harga paket</small>
                                <div class="display-6 fw-bold text-brand">
                                    {{ $formatPrice($displayBundle->price) }}
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('bundle.show', $displayBundle->id) }}" class="btn btn-brand rounded-pill px-4">
                                    Detail
                                </a>

                                <a href="{{ route('checkout.bundle.show', $displayBundle->id) }}" class="btn btn-brand-outline rounded-pill px-4">
                                    Checkout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
   </div>
</section>

<section id="hasil-rekomendasi" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Kriteria Anda
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-4">
                            Ringkasan Input
                        </h3>

                        @foreach($criteriaLabels as $field => $label)
                            @php
                                $value = $criteria[$field] ?? '-';

                                if ($field === 'butuh_rias') {
                                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Ya, butuh rias' : 'Tidak';
                                }
                            @endphp

                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">{{ $label }}</span>
                                <strong class="text-brand-dark text-end">{{ $value }}</strong>
                            </div>
                        @endforeach

                        @if(!is_null($matchScore))
                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">Skor Cocok</span>
                                <strong class="text-brand-dark">{{ $matchScore }}</strong>
                            </div>
                        @endif

                        <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                            <div class="small text-soft">
                                <strong class="text-brand-dark">Catatan:</strong>
                                Sistem mencocokkan input dengan rule aktif. Jika tidak ada rule exact, sistem menampilkan paket paling mendekati atau paket custom.
                            </div>
                        </div>
                    </div>
                </div>

                @if($selectedRule)
                    <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Rule Terpilih
                            </span>

                            <h5 class="fw-bold text-brand-dark mb-2">
                                {{ $selectedRule->rule_name ?? 'Rule Rekomendasi' }}
                            </h5>

                            <p class="text-soft small mb-3">
                                {{ $selectedRule->notes ?: 'Rule ini cocok dengan input customer dan menghasilkan paket rekomendasi.' }}
                            </p>

                            @if($selectedRule->rule_code)
                                <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                    {{ $selectedRule->rule_code }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Alur Setelah Ini
                        </span>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">1</span>
                            <p class="text-soft small mb-0">Buka detail paket untuk mengecek isi paket dan varian.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">2</span>
                            <p class="text-soft small mb-0">Lanjut checkout paket dan pilih varian item.</p>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">3</span>
                            <p class="text-soft small mb-0">Isi data customer, tanggal sewa, lalu buat pesanan.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                @if($displayBundle)
                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        Paket Direkomendasikan
                                    </span>

                                    <h2 class="fw-bold text-brand-dark mb-2">
                                        {{ $displayBundle->bundle_name }}
                                    </h2>

                                    <p class="text-soft mb-0">
                                        {{ $displayBundle->description ?: 'Paket ini berisi kombinasi item dan layanan yang cocok dengan kebutuhan acara.' }}
                                    </p>
                                </div>

                                <div class="text-md-end">
                                    <small class="text-soft d-block mb-1">Harga</small>
                                    <div class="h3 fw-bold text-brand mb-0">
                                        {{ $formatPrice($displayBundle->price) }}
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6 col-xl-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">Jenis acara</small>
                                        <strong class="text-brand-dark">{{ $displayBundle->jenis_acara ?? '-' }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">Kategori adat</small>
                                        <strong class="text-brand-dark">{{ $displayBundle->kategori_adat ?? '-' }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">Gender</small>
                                        <strong class="text-brand-dark">{{ $displayBundle->gender ?? '-' }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6 col-xl-3">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block">Budget</small>
                                        <strong class="text-brand-dark">{{ $displayBundle->budget_category ?? '-' }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('bundle.show', $displayBundle->id) }}" class="btn btn-brand rounded-pill px-4 py-3">
                                    <i class="fa fa-circle-info me-2"></i>Lihat Detail Paket
                                </a>

                                <a href="{{ route('checkout.bundle.show', $displayBundle->id) }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-cart-shopping me-2"></i>Lanjut Checkout
                                </a>

                                <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-rotate-left me-2"></i>Cari Ulang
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
                                        Item di Dalam Paket
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Cek ringkasan item, jumlah, dan ketersediaan varian sebelum checkout.
                                    </p>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $bundleItems->count() }} item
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
                                                             width="82"
                                                             height="82"
                                                             class="object-fit-cover"
                                                             onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                    </div>

                                                    <div class="flex-grow-1">
                                                        <h6 class="fw-bold text-brand-dark mb-1">
                                                            {{ $item->name ?? '-' }}
                                                        </h6>

                                                        <p class="text-soft small mb-2">
                                                            {{ $item ? \Illuminate\Support\Str::limit($item->description, 60) : 'Item tidak tersedia.' }}
                                                        </p>

                                                        <div class="d-flex flex-wrap gap-1">
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                Qty {{ $bundleItem->quantity ?? 1 }}
                                                            </span>

                                                            @if($isMakeupService)
                                                                <span class="badge bg-info rounded-pill">
                                                                    Jasa rias
                                                                </span>
                                                            @elseif($availableVariants->count())
                                                                <span class="badge bg-success rounded-pill">
                                                                    {{ $availableVariants->count() }} varian
                                                                </span>
                                                            @else
                                                                <span class="badge bg-warning text-dark rounded-pill">
                                                                    Konfirmasi stok
                                                                </span>
                                                            @endif

                                                            @if(!($bundleItem->is_required ?? true))
                                                                <span class="badge bg-secondary rounded-pill">
                                                                    Opsional
                                                                </span>
                                                            @else
                                                                <span class="badge bg-brand rounded-pill">
                                                                    Wajib
                                                                </span>
                                                            @endif
                                                        </div>

                                                        @if(!$isMakeupService && $availableVariants->count())
                                                            <div class="small text-soft mt-2">
                                                                Varian dipilih pada halaman checkout paket.
                                                            </div>
                                                        @elseif($isMakeupService)
                                                            <div class="small text-soft mt-2">
                                                                Tidak perlu memilih varian.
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
                                Paket Belum Ditemukan
                            </h2>

                            <p class="text-soft mx-auto max-w-760 mb-4">
                                Belum ada paket aktif yang dapat ditampilkan. Silakan coba kriteria lain atau lihat katalog manual.
                            </p>

                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                <a href="{{ route('recommendation.index') }}" class="btn btn-brand rounded-pill px-4 py-3">
                                    <i class="fa fa-rotate-left me-2"></i>Coba Kriteria Lain
                                </a>

                                <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-shirt me-2"></i>Lihat Katalog
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                @if($alternativeBundles->count())
                    <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Alternatif Paket
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Pilihan Lain yang Bisa Dipertimbangkan
                            </h3>

                            <div class="row g-3 qs-stagger">
                                @foreach($alternativeBundles as $altBundle)
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <h6 class="fw-bold text-brand-dark mb-2">
                                                {{ $altBundle->bundle_name }}
                                            </h6>

                                            <p class="text-soft small mb-3">
                                                {{ \Illuminate\Support\Str::limit($altBundle->description ?: 'Alternatif paket Quin Salon.', 75) }}
                                            </p>

                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                                <strong class="text-brand">
                                                    {{ $formatPrice($altBundle->price) }}
                                                </strong>

                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                    Skor {{ $altBundle->recommendation_score ?? '-' }}
                                                </span>
                                            </div>

                                            <div class="d-flex flex-wrap gap-2">
                                                <a href="{{ route('bundle.show', $altBundle->id) }}" class="btn btn-sm btn-brand rounded-pill">
                                                    Detail
                                                </a>

                                                <a href="{{ route('checkout.bundle.show', $altBundle->id) }}" class="btn btn-sm btn-brand-outline rounded-pill">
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
