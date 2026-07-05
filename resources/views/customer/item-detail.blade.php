@extends('customer.layouts.master')

@section('title', $item->name . ' - Quin Salon')

@section('content')
@php
    $typeLabels = [
        'baju_adat' => 'Baju Adat',
        'aksesoris' => 'Aksesoris',
        'jasa_rias' => 'Jasa Rias',
    ];

    $typeIcons = [
        'baju_adat' => 'fa-shirt',
        'aksesoris' => 'fa-crown',
        'jasa_rias' => 'fa-wand-magic-sparkles',
    ];

    $availableVariants = $item->itemVariants
        ->where('is_active', true)
        ->where('available_stock', '>', 0);

    $hasVariants = $availableVariants->count() > 0;
    $canOrderWithoutVariant = $item->item_type === 'jasa_rias' && !$hasVariants;
    $totalAvailableStock = $availableVariants->sum('available_stock');

    $backRoute = match ($item->item_type) {
        'jasa_rias' => route('rias.index'),
        'aksesoris' => route('accessories.index'),
        default => route('catalog'),
    };

    $backLabel = match ($item->item_type) {
        'jasa_rias' => 'Kembali ke Jasa Rias',
        'aksesoris' => 'Kembali ke Aksesoris',
        default => 'Kembali ke Katalog Baju Adat',
    };

    $rentalDates = session('rental_dates');
    $defaultRentalStart = old('rental_start', $rentalDates['rental_start'] ?? '');
    $defaultRentalEnd = old('rental_end', $rentalDates['rental_end'] ?? '');
    $todayDate = now()->toDateString();

    $formatPrice = fn ($value) => 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    $imageUrl = $item->img ? asset('img_item_upload/' . $item->img) : asset('img_item_upload/default.jpg');
    $typeLabel = $typeLabels[$item->item_type] ?? 'Item';
    $typeIcon = $typeIcons[$item->item_type] ?? 'fa-box';
@endphp

<section class="container-fluid page-header customer-hero py-5 mb-5 position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container py-5 position-relative">
        <div class="row justify-content-center text-center">
            <div class="col-lg-9 qs-reveal">
                <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                    <i class="fa {{ $typeIcon }} me-2"></i>Detail {{ $typeLabel }}
                </span>

                <h1 class="display-4 text-white fw-bold mb-3">
                    {{ $item->name }}
                </h1>

                <p class="text-white-soft mx-auto mb-4 max-w-760 lh-comfy">
                    Cek detail item, harga, varian, stok, dan ketersediaan tanggal sebelum menambahkannya ke keranjang.
                </p>

                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="#detail-item" class="btn btn-brand rounded-pill px-4 py-3">
                        <i class="fa fa-arrow-down me-2"></i>Lihat Detail
                    </a>

                    <a href="{{ $backRoute }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                        <i class="fa fa-arrow-left me-2"></i>{{ $backLabel }}
                    </a>

                    <a href="{{ route('cart.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                        <i class="fa fa-cart-shopping me-2"></i>Keranjang
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="detail-item" class="container-fluid py-5 section-cream">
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

        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg overflow-hidden qs-reveal qs-hover-lift">
                    <div class="ratio ratio-3x4 bg-cream-soft qs-hover-zoom">
                        <img src="{{ $imageUrl }}"
                             class="w-100 h-100 object-fit-contain p-3"
                             alt="{{ $item->name }}"
                             onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-2">
                                    Ringkasan
                                </span>
                                <h5 class="fw-bold text-brand-dark mb-0">Info Cepat</h5>
                            </div>
                            <span class="btn btn-icon-soft rounded-circle">
                                <i class="fa {{ $typeIcon }}"></i>
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Jenis</small>
                                    <strong class="text-brand-dark">{{ $typeLabel }}</strong>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Kategori</small>
                                    <strong class="text-brand-dark">{{ $item->category->cat_name ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Gender</small>
                                    <strong class="text-brand-dark">{{ $item->gender ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Adat</small>
                                    <strong class="text-brand-dark">{{ $item->adat_category ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="bg-brand-gradient rounded-brand p-4 text-white">
                                    <small class="text-white-muted d-block mb-1">Harga mulai dari</small>
                                    <div class="h3 fw-bold mb-0">{{ $formatPrice($item->price) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge badge-brand rounded-pill px-3 py-2">
                                <i class="fa {{ $typeIcon }} me-1"></i>{{ $typeLabel }}
                            </span>

                            <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                {{ $item->category->cat_name ?? 'Kategori' }}
                            </span>

                            @if($item->gender)
                                <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                    {{ $item->gender }}
                                </span>
                            @endif

                            @if($hasVariants)
                                <span class="badge bg-success rounded-pill px-3 py-2">
                                    {{ $availableVariants->count() }} varian tersedia
                                </span>
                            @elseif($item->item_type === 'jasa_rias')
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    Layanan tersedia
                                </span>
                            @else
                                <span class="badge bg-warning text-dark rounded-pill px-3 py-2">
                                    Konfirmasi stok
                                </span>
                            @endif
                        </div>

                        <h2 class="fw-bold text-brand-dark mb-3">
                            {{ $item->name }}
                        </h2>

                        <p class="text-soft lh-comfy mb-4">
                            {{ $item->description ?: 'Belum ada deskripsi untuk item ini.' }}
                        </p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Varian aktif</small>
                                    <strong class="text-brand-dark">{{ $availableVariants->count() }}</strong>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Stok tersedia</small>
                                    <strong class="text-brand-dark">{{ $totalAvailableStock ?: '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">Status</small>
                                    <strong class="text-brand-dark">
                                        @if($hasVariants || $canOrderWithoutVariant)
                                            Bisa dipesan
                                        @else
                                            Cek admin
                                        @endif
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mb-0">
                            <div class="d-flex gap-3 align-items-start">
                                <i class="fa fa-circle-info text-brand mt-1"></i>
                                <div>
                                    <strong class="d-block text-brand-dark mb-1">Informasi Pemesanan</strong>
                                    <span class="text-soft small">
                                        @if($hasVariants)
                                            Pilih varian dan tanggal sewa untuk mengecek ketersediaan sebelum masuk keranjang.
                                        @elseif($item->item_type === 'jasa_rias')
                                            Layanan rias dapat langsung dipesan dengan memilih tanggal layanan.
                                        @else
                                            Item belum memiliki varian atau stok tersedia. Silakan hubungi admin untuk konfirmasi.
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Tambah ke Keranjang
                                </span>
                                <h4 class="fw-bold text-brand-dark mb-2">Atur Tanggal & Jumlah</h4>
                                <p class="text-soft mb-0">Tanggal akan disimpan ke keranjang dan otomatis terbawa saat checkout.</p>
                            </div>
                            <span class="btn btn-icon-soft rounded-circle d-none d-md-inline-flex">
                                <i class="fa fa-cart-plus"></i>
                            </span>
                        </div>

                        @if($hasVariants || $canOrderWithoutVariant)
                            <form action="{{ route('cart.add', $item->id) }}" method="POST" id="addToCartForm">
                                @csrf

                                <div class="bg-cream-soft border-cream rounded-brand p-3 p-md-4 mb-4">
                                    <div class="d-flex gap-3 align-items-start">
                                        <i class="fa fa-calendar-check text-brand mt-1"></i>
                                        <div class="w-100">
                                            <strong class="d-block text-brand-dark mb-1">Tanggal Sewa Produk</strong>
                                            <span class="text-soft small d-block mb-3">Untuk baju dan aksesoris, tanggal dipakai sebagai periode sewa. Untuk rias, tanggal dipakai sebagai tanggal layanan.</span>

                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Mulai Sewa <span class="text-danger">*</span></label>
                                                    <input type="date"
                                                           name="rental_start"
                                                           id="availability_rental_start"
                                                           value="{{ $defaultRentalStart }}"
                                                           min="{{ $todayDate }}"
                                                           class="form-control rounded-pill"
                                                           required>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Selesai Sewa <span class="text-danger">*</span></label>
                                                    <input type="date"
                                                           name="rental_end"
                                                           id="availability_rental_end"
                                                           value="{{ $defaultRentalEnd }}"
                                                           min="{{ $todayDate }}"
                                                           class="form-control rounded-pill"
                                                           required>
                                                </div>
                                            </div>

                                            <div id="variantAvailabilityResult" class="alert rounded-brand mt-3 mb-0 d-none"></div>
                                        </div>
                                    </div>
                                </div>

                                @if($hasVariants)
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Pilih Varian <span class="text-danger">*</span></label>
                                        <select name="item_variant_id" id="item_variant_id" class="form-select rounded-pill" required>
                                            <option value="">-- Pilih ukuran / warna --</option>
                                            @foreach($availableVariants as $variant)
                                                <option value="{{ $variant->id }}" data-stock="{{ $variant->available_stock }}">
                                                    Ukuran {{ $variant->size ?? '-' }}
                                                    @if($variant->color)
                                                        / Warna {{ $variant->color }}
                                                    @endif
                                                    • Stok {{ $variant->available_stock }}
                                                    • {{ $formatPrice($variant->daily_price ?? $item->price) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Jumlah</label>
                                    <div class="input-group">
                                        <button type="button" class="btn btn-brand-outline btn-minus rounded-start-pill">
                                            <i class="fa fa-minus"></i>
                                        </button>
                                        <input type="number"
                                               name="quantity"
                                               id="quantity"
                                               min="1"
                                               value="1"
                                               class="form-control text-center">
                                        <button type="button" class="btn btn-brand-outline btn-plus rounded-end-pill">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" id="addToCartButton" class="btn btn-brand rounded-pill w-100 py-3 mb-3 no-loading">
                                    <i class="fa fa-cart-plus me-2"></i>Cek & Tambah ke Keranjang
                                </button>
                            </form>
                        @else
                            <div class="alert alert-warning rounded-brand mb-4">
                                <i class="fa fa-triangle-exclamation me-2"></i>
                                Item belum bisa dimasukkan ke keranjang karena varian atau stok belum tersedia.
                            </div>
                        @endif

                        <div class="d-grid gap-2">
                            <a href="{{ $backRoute }}" class="btn btn-brand-outline rounded-pill py-3">
                                <i class="fa fa-arrow-left me-2"></i>{{ $backLabel }}
                            </a>

                            <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill py-3">
                                <i class="fa fa-gift me-2"></i>Coba Rekomendasi Paket
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 rounded-brand shadow-brand mt-5 qs-reveal">
            <div class="card-body p-4 p-lg-5">
                <div class="row g-4 align-items-center mb-4">
                    <div class="col-lg">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Varian Item</span>
                        <h3 class="fw-bold text-brand-dark mb-2">Varian & Ketersediaan</h3>
                        <p class="text-soft mb-0">Cek ukuran, warna, stok, harga harian, dan status varian.</p>
                    </div>

                    <div class="col-lg-auto">
                        <span class="badge badge-brand rounded-pill px-3 py-2">
                            {{ $item->itemVariants->count() }} varian
                        </span>
                    </div>
                </div>

                @if($item->itemVariants->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-cream">
                                <tr>
                                    <th>Ukuran</th>
                                    <th>Warna</th>
                                    <th>Stok Tersedia</th>
                                    <th>Stok Total</th>
                                    <th>Harga Harian</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($item->itemVariants as $variant)
                                    <tr>
                                        <td>{{ $variant->size ?? '-' }}</td>
                                        <td>{{ $variant->color ?? '-' }}</td>
                                        <td><strong>{{ $variant->available_stock ?? 0 }}</strong></td>
                                        <td>{{ $variant->stock ?? 0 }}</td>
                                        <td>{{ $formatPrice($variant->daily_price ?? $item->price) }}</td>
                                        <td>
                                            @if($variant->is_active && $variant->available_stock > 0)
                                                <span class="badge bg-success rounded-pill">Tersedia</span>
                                            @else
                                                <span class="badge bg-secondary rounded-pill">Tidak tersedia</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif($item->item_type === 'jasa_rias')
                    <div class="alert alert-info rounded-brand mb-0">
                        <i class="fa fa-circle-info me-2"></i>
                        Layanan rias tidak wajib menggunakan varian ukuran atau warna.
                    </div>
                @else
                    <div class="alert alert-warning rounded-brand mb-0">
                        <i class="fa fa-triangle-exclamation me-2"></i>
                        Varian item belum tersedia. Silakan hubungi admin untuk konfirmasi stok.
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('addToCartForm');
    const variantSelect = document.getElementById('item_variant_id');
    const quantityInput = document.getElementById('quantity');
    const startInput = document.getElementById('availability_rental_start');
    const endInput = document.getElementById('availability_rental_end');
    const resultBox = document.getElementById('variantAvailabilityResult');
    const submitButton = document.getElementById('addToCartButton');

    let lastAvailabilityStatus = null;

    function syncMaxQuantity() {
        if (!quantityInput) {
            return;
        }

        if (!variantSelect) {
            quantityInput.max = 99;
            return;
        }

        const selectedOption = variantSelect.options[variantSelect.selectedIndex];
        const stock = selectedOption ? Number(selectedOption.dataset.stock || 1) : 1;

        quantityInput.max = stock;

        if (Number(quantityInput.value || 1) > stock) {
            quantityInput.value = stock;
        }
    }

    function showAvailabilityMessage(type, message) {
        if (!resultBox) {
            return;
        }

        resultBox.className = 'alert rounded-brand mt-3 mb-0 alert-' + type;
        resultBox.innerHTML = message;
        resultBox.classList.remove('d-none');
    }

    function hideAvailabilityMessage() {
        if (!resultBox) {
            return;
        }

        resultBox.classList.add('d-none');
        resultBox.innerHTML = '';
    }

    function setButtonDisabled(disabled) {
        if (!submitButton) {
            return;
        }

        submitButton.disabled = disabled;
    }

    function checkAvailability() {
        lastAvailabilityStatus = null;

        if (!startInput || !endInput || !quantityInput) {
            setButtonDisabled(false);
            return;
        }

        const rentalStart = startInput.value;
        const rentalEnd = endInput.value;
        const quantity = quantityInput.value || 1;

        if (!rentalStart || !rentalEnd) {
            hideAvailabilityMessage();
            setButtonDisabled(false);
            return;
        }

        if (!variantSelect) {
            showAvailabilityMessage(
                'success',
                '<i class="fa fa-circle-check me-2"></i>Tanggal sudah dipilih dan akan dibawa ke keranjang.'
            );
            setButtonDisabled(false);
            return;
        }

        const variantId = variantSelect.value;

        if (!variantId) {
            hideAvailabilityMessage();
            setButtonDisabled(false);
            return;
        }

        showAvailabilityMessage('light', '<i class="fa fa-spinner fa-spin me-2"></i>Mengecek ketersediaan tanggal...');

        const url = new URL("{{ route('availability.variant') }}", window.location.origin);
        url.searchParams.set('item_variant_id', variantId);
        url.searchParams.set('rental_start', rentalStart);
        url.searchParams.set('rental_end', rentalEnd);
        url.searchParams.set('quantity', quantity);

        fetch(url.toString(), {
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Gagal mengecek ketersediaan.');
                }

                return response.json();
            })
            .then(function (data) {
                lastAvailabilityStatus = data.available ? 'available' : 'unavailable';

                if (data.available) {
                    showAvailabilityMessage(
                        'success',
                        '<i class="fa fa-circle-check me-2"></i>' +
                        '<strong>Tersedia.</strong> ' +
                        data.message +
                        '<br><small>Tanggal ini akan tersimpan di keranjang.</small>'
                    );
                    setButtonDisabled(false);
                } else {
                    showAvailabilityMessage(
                        'danger',
                        '<i class="fa fa-circle-exclamation me-2"></i>' +
                        '<strong>Tidak tersedia.</strong> ' +
                        data.message
                    );
                    setButtonDisabled(true);
                }
            })
            .catch(function () {
                lastAvailabilityStatus = null;
                showAvailabilityMessage(
                    'warning',
                    '<i class="fa fa-triangle-exclamation me-2"></i>Gagal mengecek ketersediaan. Sistem tetap akan mengecek ulang saat item ditambahkan.'
                );
                setButtonDisabled(false);
            });
    }

    if (variantSelect && quantityInput) {
        variantSelect.addEventListener('change', function () {
            syncMaxQuantity();
            checkAvailability();
        });
    }

    if (quantityInput) {
        quantityInput.addEventListener('input', checkAvailability);
        quantityInput.addEventListener('change', checkAvailability);
        syncMaxQuantity();
    }

    if (startInput) {
        startInput.addEventListener('change', checkAvailability);
    }

    if (endInput) {
        endInput.addEventListener('change', checkAvailability);
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            if (variantSelect && lastAvailabilityStatus === 'unavailable') {
                event.preventDefault();
                showAvailabilityMessage(
                    'danger',
                    '<i class="fa fa-circle-exclamation me-2"></i>Varian tidak tersedia pada tanggal yang dipilih. Silakan pilih tanggal lain.'
                );
            }
        });
    }

    checkAvailability();
});
</script>
@endsection
