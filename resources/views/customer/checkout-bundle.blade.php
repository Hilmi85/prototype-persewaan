@extends('customer.layouts.master')

@section('title', 'Checkout Paket - Quin Salon')

@section('content')
@php
    $bundleItems = collect($bundle->bundleItems ?? []);
    $bundlePrice = $bundle->price ?? $bundle->bundle_price ?? 0;

    $rentalTermsService = app(\App\Services\RentalTermsService::class);
    $rentalTerms = $rentalTermsService->rules();

    $todayDate = now()->toDateString();
    $eventDateValue = old('event_date');
    $rentalStartValue = old('rental_start');
    $rentalEndValue = old('rental_end');
    $makeupDateValue = old('makeup_date');

    $totalItems = $bundleItems->count();

    $totalRequiredItems = $bundleItems->filter(function ($bundleItem) {
        return (bool) ($bundleItem->is_required ?? true);
    })->count();

    $totalVariantItems = $bundleItems->filter(function ($bundleItem) {
        $item = $bundleItem->item ?? null;

        if (!$item || $item->item_type === 'jasa_rias') {
            return false;
        }

        return true;
    })->count();

    $totalAvailableVariantItems = $bundleItems->filter(function ($bundleItem) {
        $item = $bundleItem->item ?? null;

        if (!$item || $item->item_type === 'jasa_rias') {
            return false;
        }

        return $item->itemVariants
            ->where('is_active', true)
            ->where('available_stock', '>', 0)
            ->count() > 0;
    })->count();

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $firstItem = $bundleItems->first()?->item;

    $heroImage = $firstItem && $firstItem->img
        ? asset('img_item_upload/' . $firstItem->img)
        : asset('img_item_upload/default.jpg');

    $cannotCheckout = $bundleItems->isEmpty() || ($totalVariantItems > $totalAvailableVariantItems);
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-cart-shopping me-2"></i>Checkout Paket Quin Salon
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Lengkapi Checkout Paket
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Pilih varian item paket, isi data pemesan, tentukan jadwal acara, lalu pilih metode pembayaran.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#checkout-bundle-form" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Isi Checkout
                        </a>

                        <a href="{{ route('bundle.show', $bundle->id) }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-box-open me-2"></i>Detail Paket
                        </a>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-rotate-left me-2"></i>Rekomendasi Lagi
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Item paket</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalAvailableVariantItems }}">0</span>
                                </div>
                                <small class="text-white-muted">Item siap varian</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalRequiredItems }}">0</span>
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
                            {{ $bundle->is_custom ? 'Paket Custom' : 'Paket Rekomendasi' }}
                        </span>

                        <h4 class="fw-bold text-brand-dark mb-2">
                            {{ $bundle->bundle_name }}
                        </h4>

                        <p class="text-soft small mb-4">
                            {{ \Illuminate\Support\Str::limit($bundle->description ?: 'Paket bundling Quin Salon untuk kebutuhan acara pelanggan.', 120) }}
                        </p>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white">
                            <small class="text-white-muted d-block mb-1">Harga paket</small>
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

<section id="checkout-bundle-form" class="container-fluid py-5 section-cream">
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

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <strong>
                    <i class="fa fa-triangle-exclamation me-2"></i>Data belum valid.
                </strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('checkout.bundle.store', $bundle->id) }}" method="POST">
            @csrf

            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Data Customer
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Informasi Pemesan
                            </h3>

                            <p class="text-soft mb-4">
                                Data ini digunakan untuk konfirmasi pesanan dan pengecekan status pesanan.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="fullname"
                                           value="{{ old('fullname') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Masukkan nama lengkap"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Nomor WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="phone"
                                           value="{{ old('phone') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Contoh: 08123456789"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Email
                                    </label>
                                    <input type="email"
                                           name="email"
                                           value="{{ old('email') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="nama@email.com">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Gender
                                    </label>
                                    <select name="gender" class="form-select rounded-pill py-3">
                                        <option value="">Pilih Gender</option>
                                        <option value="Laki-laki" {{ old('gender', $bundle->gender) == 'Laki-laki' ? 'selected' : '' }}>
                                            Laki-laki
                                        </option>
                                        <option value="Perempuan" {{ old('gender', $bundle->gender) == 'Perempuan' ? 'selected' : '' }}>
                                            Perempuan
                                        </option>
                                        <option value="Unisex" {{ old('gender', $bundle->gender) == 'Unisex' ? 'selected' : '' }}>
                                            Unisex
                                        </option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Alamat
                                    </label>
                                    <textarea name="address"
                                              class="form-control rounded-brand"
                                              rows="3"
                                              placeholder="Masukkan alamat lengkap">{{ old('address') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Data Acara & Booking
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Jadwal Pemakaian
                            </h3>

                            <p class="text-soft mb-4">
                                Tanggal acara wajib berada di dalam rentang tanggal sewa.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Jenis Acara
                                    </label>
                                    <input type="text"
                                           name="jenis_acara"
                                           value="{{ old('jenis_acara', $bundle->jenis_acara) }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Pernikahan, Lamaran, Wisuda">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Kategori Adat
                                    </label>
                                    <input type="text"
                                           name="kategori_adat"
                                           value="{{ old('kategori_adat', $bundle->kategori_adat) }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Jawa, Sunda, Bali">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Budget
                                    </label>
                                    <select name="budget" class="form-select rounded-pill py-3">
                                        <option value="">Pilih Budget</option>
                                        <option value="Rendah" {{ old('budget', $bundle->budget_category) == 'Rendah' ? 'selected' : '' }}>Rendah</option>
                                        <option value="Sedang" {{ old('budget', $bundle->budget_category) == 'Sedang' ? 'selected' : '' }}>Sedang</option>
                                        <option value="Tinggi" {{ old('budget', $bundle->budget_category) == 'Tinggi' ? 'selected' : '' }}>Tinggi</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Butuh Rias? <span class="text-danger">*</span>
                                    </label>
                                    <select name="butuh_rias" class="form-select rounded-pill py-3" required>
                                        <option value="1" {{ old('butuh_rias', $bundle->butuh_rias ? '1' : '0') == '1' ? 'selected' : '' }}>
                                            Ya
                                        </option>
                                        <option value="0" {{ old('butuh_rias', $bundle->butuh_rias ? '1' : '0') == '0' ? 'selected' : '' }}>
                                            Tidak
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Tanggal Acara <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="event_date"
                                           value="{{ $eventDateValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Mulai Sewa <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="rental_start"
                                           value="{{ $rentalStartValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Selesai Sewa <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="rental_end"
                                           value="{{ $rentalEndValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Tanggal Rias
                                    </label>
                                    <input type="date"
                                           name="makeup_date"
                                           value="{{ $makeupDateValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Metode Pembayaran <span class="text-danger">*</span>
                                    </label>
                                    <select name="payment_method" class="form-select rounded-pill py-3" required>
                                        <option value="tunai" {{ old('payment_method', 'tunai') == 'tunai' ? 'selected' : '' }}>
                                            Tunai / Cash
                                        </option>
                                        <option value="qris" {{ old('payment_method') == 'qris' ? 'selected' : '' }}>
                                            QRIS Midtrans
                                        </option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Catatan
                                    </label>
                                    <textarea name="notes"
                                              class="form-control rounded-brand"
                                              rows="3"
                                              placeholder="Tambahkan catatan khusus jika ada">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Pilih Varian Paket
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Varian Item Paket
                            </h3>

                            <p class="text-soft mb-4">
                                Pilih varian untuk baju adat atau aksesoris. Item jasa rias tidak perlu memilih varian.
                            </p>

                            @if($bundleItems->count())
                                <div class="vstack gap-3 qs-stagger">
                                    @foreach($bundleItems as $bundleItem)
                                        @php
                                            $item = $bundleItem->item;
                                            $availableVariants = $item
                                                ? $item->itemVariants->where('is_active', true)->where('available_stock', '>', 0)->values()
                                                : collect();

                                            $isMakeupService = $item && $item->item_type === 'jasa_rias';
                                            $itemImage = $item && $item->img
                                                ? asset('img_item_upload/' . $item->img)
                                                : asset('img_item_upload/default.jpg');
                                        @endphp

                                        <div class="bundle-item-box">
                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-5">
                                                    <div class="d-flex gap-3 align-items-center">
                                                        <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                            <img src="{{ $itemImage }}"
                                                                 alt="{{ $item->name ?? 'Item Paket' }}"
                                                                 width="82"
                                                                 height="82"
                                                                 class="object-fit-cover"
                                                                 onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                        </div>

                                                        <div>
                                                            <h6 class="fw-bold text-brand-dark mb-1">
                                                                {{ $item->name ?? '-' }}
                                                            </h6>

                                                            <div class="d-flex flex-wrap gap-1">
                                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                    Qty {{ $bundleItem->quantity ?? 1 }}
                                                                </span>

                                                                <span class="badge bg-white text-brand-dark border rounded-pill">
                                                                    {{ $item && $item->category ? $item->category->cat_name : '-' }}
                                                                </span>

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
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-7">
                                                    @if(!$item)
                                                        <div class="alert alert-warning rounded-brand mb-0">
                                                            <strong>Item tidak tersedia.</strong>
                                                            <div class="small mt-1">Item pada paket perlu dicek ulang oleh admin.</div>
                                                        </div>
                                                    @elseif($isMakeupService)
                                                        <div class="alert alert-info rounded-brand mb-0">
                                                            <i class="fa fa-wand-magic-sparkles me-2"></i>
                                                            Layanan rias tidak membutuhkan varian.
                                                        </div>
                                                    @elseif($availableVariants->count())
                                                        <label class="form-label fw-bold text-brand-dark">
                                                            Pilih Varian <span class="text-danger">*</span>
                                                        </label>

                                                        <select name="bundle_variants[{{ $item->id }}]" class="form-select rounded-pill py-3" required>
                                                            <option value="">Pilih varian tersedia</option>

                                                            @foreach($availableVariants as $variant)
                                                                <option value="{{ $variant->id }}"
                                                                        {{ old("bundle_variants.{$item->id}") == $variant->id ? 'selected' : '' }}>
                                                                    {{ $variant->size ?? '-' }}
                                                                    @if($variant->color)
                                                                        / {{ $variant->color }}
                                                                    @endif
                                                                    • Stok {{ $variant->available_stock }}
                                                                    @if($variant->daily_price)
                                                                        • {{ $formatPrice($variant->daily_price) }}
                                                                    @endif
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        <small class="text-soft d-block mt-2">
                                                            Stok akan dicek ulang berdasarkan tanggal sewa saat checkout dibuat.
                                                        </small>
                                                    @else
                                                        <div class="alert alert-warning rounded-brand mb-0">
                                                            <strong>Varian belum tersedia.</strong>
                                                            <div class="small mt-1">
                                                                Item ini perlu dikonfirmasi admin sebelum dapat diproses.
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

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Aturan Sewa
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Persetujuan Digital
                            </h3>

                            <p class="text-soft mb-4">
                                Baca dan setujui aturan sewa sebelum membuat pesanan paket.
                            </p>

                            <div class="accordion" id="rentalTermsAccordionBundle">
                                @foreach($rentalTerms as $index => $term)
                                    <div class="accordion-item border-cream rounded-brand overflow-hidden mb-3">
                                        <h2 class="accordion-header" id="rentalTermBundleHeading{{ $index }}">
                                            <button class="accordion-button collapsed bg-white fw-bold text-brand-dark"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rentalTermBundleCollapse{{ $index }}"
                                                    aria-expanded="false"
                                                    aria-controls="rentalTermBundleCollapse{{ $index }}">
                                                {{ $index + 1 }}. {{ $term['title'] }}
                                            </button>
                                        </h2>

                                        <div id="rentalTermBundleCollapse{{ $index }}"
                                             class="accordion-collapse collapse"
                                             aria-labelledby="rentalTermBundleHeading{{ $index }}"
                                             data-bs-parent="#rentalTermsAccordionBundle">
                                            <div class="accordion-body text-soft">
                                                {{ $term['description'] }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-cream bg-cream-soft rounded-brand p-3 mt-3">
                                <div class="form-check">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           name="agree_terms"
                                           value="1"
                                           id="agreeTermsBundle"
                                           {{ old('agree_terms') ? 'checked' : '' }}
                                           required>

                                    <label class="form-check-label" for="agreeTermsBundle">
                                        Saya menyetujui aturan sewa, pengembalian barang, denda keterlambatan,
                                        serta tanggung jawab kerusakan atau kehilangan.
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="sticky-summary">
                        <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal mb-4">
                            <div class="card-body p-4 p-lg-5">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Ringkasan Paket
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-3">
                                    {{ $bundle->bundle_name }}
                                </h3>

                                <p class="text-soft mb-4">
                                    {{ \Illuminate\Support\Str::limit($bundle->description ?: 'Paket bundling Quin Salon.', 110) }}
                                </p>

                                <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                                    <small class="text-white-muted d-block mb-1">Total harga paket</small>
                                    <div class="display-6 fw-bold mb-0">
                                        {{ $formatPrice($bundlePrice) }}
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Total item</span>
                                    <strong class="text-brand-dark">{{ $totalItems }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Item wajib</span>
                                    <strong class="text-brand-dark">{{ $totalRequiredItems }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <span class="text-soft">Butuh varian</span>
                                    <strong class="text-brand-dark">{{ $totalVariantItems }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 py-3">
                                    <span class="text-soft">Varian tersedia</span>
                                    <strong class="{{ $totalVariantItems === $totalAvailableVariantItems ? 'text-success' : 'text-warning' }}">
                                        {{ $totalAvailableVariantItems }}/{{ $totalVariantItems }}
                                    </strong>
                                </div>

                                @if($cannotCheckout)
                                    <div class="alert alert-warning rounded-brand mt-4">
                                        <small>
                                            Paket belum bisa langsung diproses karena ada item non-rias yang belum memiliki varian tersedia
                                            atau isi paket masih kosong. Silakan kembali ke detail paket atau hubungi admin.
                                        </small>
                                    </div>
                                @else
                                    <div class="alert bg-cream-soft border-cream rounded-brand mt-4">
                                        <small class="text-soft">
                                            Jika memilih QRIS, halaman berikutnya akan menampilkan pembayaran Midtrans.
                                            Jika memilih tunai, pembayaran dikonfirmasi admin.
                                        </small>
                                    </div>
                                @endif

                                <button type="submit" class="btn btn-brand rounded-pill w-100 py-3" {{ $cannotCheckout ? 'disabled' : '' }}>
                                    <i class="fa fa-check-circle me-2"></i>Buat Pesanan Paket
                                </button>

                                <a href="{{ route('bundle.show', $bundle->id) }}" class="btn btn-brand-outline rounded-pill w-100 py-3 mt-2">
                                    <i class="fa fa-arrow-left me-2"></i>Kembali ke Detail
                                </a>

                                @if($contact)
                                    <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0 text-center">
                                        <small class="text-soft">
                                            Butuh bantuan?
                                            <a href="{{ $contact->whatsapp_url }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="fw-bold text-brand text-decoration-none">
                                                Hubungi {{ $contact->contact_name }}
                                            </a>
                                        </small>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Jadwal Aktif
                                </span>

                                <div class="d-flex justify-content-between gap-3 mb-3">
                                    <span class="text-soft">Tanggal acara</span>
                                    <strong class="text-brand-dark" id="bundleEventPreview">{{ $eventDateValue ?: '-' }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 mb-3">
                                    <span class="text-soft">Mulai sewa</span>
                                    <strong class="text-brand-dark" id="bundleStartPreview">{{ $rentalStartValue ?: '-' }}</strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3">
                                    <span class="text-soft">Selesai sewa</span>
                                    <strong class="text-brand-dark" id="bundleEndPreview">{{ $rentalEndValue ?: '-' }}</strong>
                                </div>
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
    const eventDateInput = document.querySelector('input[name="event_date"]');
    const rentalStartInput = document.querySelector('input[name="rental_start"]');
    const rentalEndInput = document.querySelector('input[name="rental_end"]');
    const makeupDateInput = document.querySelector('input[name="makeup_date"]');

    const eventPreview = document.getElementById('bundleEventPreview');
    const startPreview = document.getElementById('bundleStartPreview');
    const endPreview = document.getElementById('bundleEndPreview');

    function setPreview(element, value) {
        if (element) {
            element.textContent = value || '-';
        }
    }

    function syncBundleDates() {
        if (rentalStartInput && eventDateInput && rentalStartInput.value) {
            eventDateInput.min = rentalStartInput.value;

            if (eventDateInput.value && eventDateInput.value < rentalStartInput.value) {
                eventDateInput.value = rentalStartInput.value;
            }
        }

        if (rentalStartInput && rentalEndInput && rentalStartInput.value) {
            rentalEndInput.min = rentalStartInput.value;

            if (rentalEndInput.value && rentalEndInput.value < rentalStartInput.value) {
                rentalEndInput.value = rentalStartInput.value;
            }
        }

        if (eventDateInput && rentalEndInput && eventDateInput.value) {
            rentalEndInput.min = eventDateInput.value;

            if (rentalEndInput.value && rentalEndInput.value < eventDateInput.value) {
                rentalEndInput.value = eventDateInput.value;
            }
        }

        if (eventDateInput && makeupDateInput && eventDateInput.value) {
            makeupDateInput.max = eventDateInput.value;

            if (makeupDateInput.value && makeupDateInput.value > eventDateInput.value) {
                makeupDateInput.value = eventDateInput.value;
            }
        }

        setPreview(eventPreview, eventDateInput ? eventDateInput.value : '');
        setPreview(startPreview, rentalStartInput ? rentalStartInput.value : '');
        setPreview(endPreview, rentalEndInput ? rentalEndInput.value : '');
    }

    [eventDateInput, rentalStartInput, rentalEndInput, makeupDateInput].forEach(function (input) {
        if (input) {
            input.addEventListener('change', syncBundleDates);
            input.addEventListener('input', syncBundleDates);
        }
    });

    syncBundleDates();
});
</script>
@endsection
