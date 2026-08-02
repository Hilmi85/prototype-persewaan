@extends('customer.layouts.master')

@section('title', 'Checkout Keranjang - Quin Salon')

@section('content')
@php
    $cartItems = collect($cartItems ?? []);
    $rentalDates = $rentalDates ?? session('rental_dates');
    $contact = $contact ?? null;
    $recommendationInput = session('recommendation_input', []);
    $hasRentalItems = $hasRentalItems ?? $cartItems->contains(
        fn ($cartItem) => !($cartItem['is_service'] ?? false)
    );
    $hasServiceItems = $hasServiceItems ?? $cartItems->contains(
        fn ($cartItem) => (bool) ($cartItem['is_service'] ?? false)
    );
    $firstServiceItem = $cartItems->first(
        fn ($cartItem) => (bool) ($cartItem['is_service'] ?? false)
    );
    $latestServiceDate = $cartItems
        ->where('is_service', true)
        ->pluck('service_date')
        ->filter()
        ->sort()
        ->last();

    $rentalStartValue = old('rental_start', $rentalDates['rental_start'] ?? '');
    $rentalEndValue = old('rental_end', $rentalDates['rental_end'] ?? '');
    $eventDateDefault = collect([
        $recommendationInput['tanggal_mulai_sewa'] ?? null,
        $rentalStartValue ?: null,
        $latestServiceDate,
    ])->filter()->sort()->last() ?? '';
    $eventDateValue = old(
        'event_date',
        $eventDateDefault
    );
    if (!$eventDateValue && $firstServiceItem) {
        $eventDateValue = $firstServiceItem['service_date'] ?? '';
    }
    $makeupDateValue = old(
        'makeup_date',
        $firstServiceItem['service_date'] ?? ''
    );
    $selectedEventType = (string) old(
        'jenis_acara',
        $recommendationInput['jenis_acara'] ?? ''
    );
    $selectedAdat = (string) old(
        'kategori_adat',
        $recommendationInput['kategori_adat'] ?? 'Tidak Ada'
    );
    $selectedGender = (string) old(
        'gender',
        $recommendationInput['gender'] ?? 'Tidak Ditentukan'
    );
    $selectedBudget = (string) old(
        'budget',
        $recommendationInput['budget'] ?? 'Custom'
    );
    $selectedButuhRias = (string) old(
        'butuh_rias',
        ($recommendationInput['butuh_rias'] ?? $hasServiceItems) ? '1' : '0'
    );
    $selectedPaymentMethod = (string) old('payment_method', 'tunai');
    $eventLocationValue = old(
        'event_location',
        $recommendationInput['lokasi_acara'] ?? auth()->user()?->address
    );
    $usesAdat = in_array(
        $selectedEventType,
        $formOptions['kategoriAdatRelevantEvents'] ?? [],
        true
    );
    $usesGender = in_array(
        $selectedEventType,
        $formOptions['genderRelevantEvents'] ?? [],
        true
    );
    $usesMakeup = in_array(
        $selectedEventType,
        $formOptions['butuhRiasRelevantEvents'] ?? [],
        true
    );

    $rentalTermsService = app(\App\Services\RentalTermsService::class);
    $rentalTerms = $rentalTermsService->rules();

    $todayDate = now()->toDateString();

    $totalQuantity = $cartItems->sum(function ($cartItem) {
        return max(1, (int) ($cartItem['quantity'] ?? 1));
    });
    $rentalItemCount = $cartItems->where('is_service', false)->count();
    $serviceItemCount = $cartItems->where('is_service', true)->count();
    $grandTotal = (int) ($quote['grand_total'] ?? $subtotal ?? 0);
    $qrisAvailable = $grandTotal > 0;
    if (!$qrisAvailable && $selectedPaymentMethod === 'qris') {
        $selectedPaymentMethod = 'tunai';
    }
    $cartModeLabel = $hasRentalItems && $hasServiceItems
        ? 'Barang sewaan & jasa rias'
        : ($hasServiceItems ? 'Jasa rias' : 'Barang sewaan');

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-credit-card me-2"></i>Quin Salon • Checkout
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Lengkapi Data Pesanan
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Isi data customer, jadwal acara, dan metode pembayaran. Jadwal barang serta jasa rias tetap diproses dengan aturan masing-masing.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#checkout-cart-form" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Isi Checkout
                        </a>

                        <a href="{{ route('cart.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-cart-shopping me-2"></i>Kembali ke Keranjang
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Tambah Item
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $cartItems->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Jenis item</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalQuantity }}">0</span>
                                </div>
                                <small class="text-white-muted">Total qty</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="4">0</span>
                                </div>
                                <small class="text-white-muted">Tahap checkout</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Total Pembayaran
                        </span>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">Grand total</small>
                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($grandTotal) }}
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">1</span>
                            <p class="text-soft small mb-0">Isi data pemesan dan kontak aktif.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">2</span>
                            <p class="text-soft small mb-0">
                                {{ $hasRentalItems
                                    ? 'Pastikan tanggal acara berada dalam rentang sewa barang.'
                                    : 'Pastikan tanggal acara sesuai dengan jadwal jasa rias.' }}
                            </p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">3</span>
                            <p class="text-soft small mb-0">Pilih metode pembayaran tunai atau QRIS.</p>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">4</span>
                            <p class="text-soft small mb-0">Setujui ketentuan pesanan sebelum membuat pesanan.</p>
                        </div>

                        <div class="d-flex justify-content-between gap-3 pt-3 mt-3 border-top">
                            <span class="text-soft small">Jenis checkout</span>
                            <strong class="text-brand-dark small text-end">{{ $cartModeLabel }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="checkout-cart-form" class="container-fluid py-5 section-cream">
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

        <form id="cartCheckoutForm" action="{{ route('checkout.cart.store') }}" method="POST">
            @csrf
            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
            <input type="hidden" name="quantity" value="1">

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
                                    <label for="checkout_fullname" class="form-label fw-bold text-brand-dark">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="fullname"
                                           id="checkout_fullname"
                                           value="{{ old('fullname', auth()->user()?->fullname) }}"
                                           maxlength="255"
                                           autocomplete="name"
                                           class="form-control rounded-pill py-3 @error('fullname') is-invalid @enderror"
                                           placeholder="Masukkan nama lengkap"
                                           required>
                                    @error('fullname')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="checkout_phone" class="form-label fw-bold text-brand-dark">
                                        No. WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="phone"
                                           id="checkout_phone"
                                           value="{{ old('phone', auth()->user()?->phone) }}"
                                           maxlength="30"
                                           autocomplete="tel"
                                           inputmode="tel"
                                           class="form-control rounded-pill py-3 @error('phone') is-invalid @enderror"
                                           placeholder="Contoh: 08123456789"
                                           required>
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="checkout_email" class="form-label fw-bold text-brand-dark">
                                        Email
                                    </label>
                                    <input type="email"
                                           name="email"
                                           id="checkout_email"
                                           value="{{ old('email', auth()->user()?->email) }}"
                                           maxlength="255"
                                           autocomplete="email"
                                           class="form-control rounded-pill py-3 @error('email') is-invalid @enderror"
                                           placeholder="nama@email.com">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="checkout_address" class="form-label fw-bold text-brand-dark">
                                        Alamat Customer
                                    </label>
                                    <textarea name="address"
                                              id="checkout_address"
                                              maxlength="2000"
                                              autocomplete="street-address"
                                              class="form-control rounded-brand @error('address') is-invalid @enderror"
                                              rows="3"
                                              placeholder="Alamat domisili customer">{{ old('address', auth()->user()?->address) }}</textarea>
                                    @error('address')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Detail Acara
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Jadwal & Kebutuhan
                            </h3>

                            <p class="text-soft mb-4">
                                Jadwal sewa barang dan jadwal jasa rias diproses dengan aturan yang berbeda.
                            </p>

                            @if($hasRentalItems && $rentalDates)
                                <div class="alert alert-success rounded-brand">
                                    <i class="fa fa-circle-check me-2"></i>
                                    Jadwal sewa barang:
                                    {{ \Carbon\Carbon::parse($rentalDates['rental_start'])->format('d-m-Y') }}
                                    sampai
                                    {{ \Carbon\Carbon::parse($rentalDates['rental_end'])->format('d-m-Y') }}.
                                </div>
                            @elseif($hasRentalItems)
                                <div class="alert alert-warning rounded-brand">
                                    <i class="fa fa-triangle-exclamation me-2"></i>
                                    Tanggal sewa belum ditemukan. Silakan kembali ke keranjang untuk mengatur tanggal.
                                </div>
                            @endif

                            @if($hasServiceItems)
                                <div class="alert alert-success rounded-brand">
                                    <i class="fa fa-calendar-check me-2"></i>
                                    Jadwal jasa rias telah dipilih dari halaman detail layanan dan ditampilkan kembali pada ringkasan.
                                    <div class="small mt-2">
                                        Jika tanggal, jam, atau lokasi belum tepat, kembali ke
                                        <a href="{{ route('cart.index') }}" class="alert-link">keranjang</a>
                                        untuk menghapus jadwal lama, lalu pilih ulang layanan.
                                    </div>
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="cart_jenis_acara" class="form-label fw-bold text-brand-dark">
                                        Jenis Acara <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        name="jenis_acara"
                                        id="cart_jenis_acara"
                                        class="form-select rounded-pill py-3 @error('jenis_acara') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">Pilih jenis acara</option>
                                        @foreach(($formOptions['jenisAcara'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected($selectedEventType === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('jenis_acara')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="checkout_event_date" class="form-label fw-bold text-brand-dark">
                                        Tanggal Acara <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        name="event_date"
                                        id="checkout_event_date"
                                        value="{{ $eventDateValue }}"
                                        min="{{ $todayDate }}"
                                        data-service-min-date="{{ $latestServiceDate }}"
                                        class="form-control rounded-pill py-3 @error('event_date') is-invalid @enderror"
                                        required
                                    >
                                    @error('event_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="checkout_event_location" class="form-label fw-bold text-brand-dark">
                                        Lokasi Acara <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        name="event_location"
                                        id="checkout_event_location"
                                        rows="2"
                                        maxlength="2000"
                                        class="form-control rounded-brand @error('event_location') is-invalid @enderror"
                                        placeholder="Contoh: Gedung Serbaguna Jombang atau Quin Salon"
                                        required
                                    >{{ $eventLocationValue }}</textarea>
                                    @error('event_location')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-soft d-block mt-2">
                                        Lokasi acara berbeda dari alamat domisili customer.
                                    </small>
                                </div>

                                <input type="hidden" name="makeup_date" value="{{ $makeupDateValue }}">

                                @if($hasRentalItems)
                                    <div class="col-md-6">
                                        <label for="checkout_rental_start" class="form-label fw-bold text-brand-dark">
                                            Mulai Sewa Barang <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="date"
                                            name="rental_start"
                                            id="checkout_rental_start"
                                            value="{{ $rentalStartValue }}"
                                            min="{{ $todayDate }}"
                                            class="form-control rounded-pill py-3 @error('rental_start') is-invalid @enderror"
                                            required
                                        >
                                        @error('rental_start')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="checkout_rental_end" class="form-label fw-bold text-brand-dark">
                                            Selesai Sewa Barang <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="date"
                                            name="rental_end"
                                            id="checkout_rental_end"
                                            value="{{ $rentalEndValue }}"
                                            min="{{ $todayDate }}"
                                            class="form-control rounded-pill py-3 @error('rental_end') is-invalid @enderror"
                                            required
                                        >
                                        @error('rental_end')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                                <div class="col-md-6 {{ $usesAdat ? '' : 'd-none' }}" id="checkoutAdatField">
                                    <label for="cart_kategori_adat" class="form-label fw-bold text-brand-dark">
                                        Kategori Adat <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        name="kategori_adat"
                                        id="cart_kategori_adat"
                                        class="form-select rounded-pill py-3 @error('kategori_adat') is-invalid @enderror"
                                        @if($usesAdat) required @endif
                                    >
                                        <option value="">Pilih kategori adat</option>
                                        @foreach(($formOptions['kategoriAdat'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected($selectedAdat === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('kategori_adat')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 {{ $usesGender ? '' : 'd-none' }}" id="checkoutGenderField">
                                    <label for="checkout_gender" class="form-label fw-bold text-brand-dark">
                                        Gender Target <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        name="gender"
                                        id="checkout_gender"
                                        class="form-select rounded-pill py-3 @error('gender') is-invalid @enderror"
                                        @if($usesGender) required @endif
                                    >
                                        @foreach(($formOptions['gender'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected($selectedGender === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('gender')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 {{ $usesMakeup ? '' : 'd-none' }}" id="checkoutMakeupField">
                                    <label for="checkout_butuh_rias" class="form-label fw-bold text-brand-dark">
                                        Membutuhkan Jasa Rias? <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        name="butuh_rias"
                                        id="checkout_butuh_rias"
                                        class="form-select rounded-pill py-3 @error('butuh_rias') is-invalid @enderror"
                                        @if($usesMakeup) required @endif
                                    >
                                        <option value="1" @selected($selectedButuhRias === '1')>Ya</option>
                                        <option value="0" @selected($selectedButuhRias === '0')>Tidak</option>
                                    </select>
                                    @error('butuh_rias')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="checkout_budget" class="form-label fw-bold text-brand-dark">
                                        Kategori Budget <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        name="budget"
                                        id="checkout_budget"
                                        class="form-select rounded-pill py-3 @error('budget') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">Pilih kategori budget</option>
                                        @foreach(($formOptions['budget'] ?? []) as $option)
                                            <option value="{{ $option }}" @selected($selectedBudget === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('budget')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="checkout_notes" class="form-label fw-bold text-brand-dark">
                                        Catatan Pesanan
                                    </label>
                                    <textarea
                                        name="notes"
                                        id="checkout_notes"
                                        class="form-control rounded-brand @error('notes') is-invalid @enderror"
                                        rows="3"
                                        maxlength="5000"
                                        placeholder="Catatan ukuran, kebutuhan acara, atau informasi tambahan untuk admin"
                                    >{{ old('notes', $recommendationInput['catatan_customer'] ?? '') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Pembayaran & Aturan
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-3">
                                Metode Pembayaran
                            </h3>

                            <p class="text-soft mb-4">
                                Pilih satu metode pembayaran. Nominal selalu diambil dari total resmi backend.
                            </p>

                            <div class="mb-4">
                                <label for="checkout_payment_method" class="form-label fw-bold text-brand-dark">
                                    Metode Pembayaran <span class="text-danger">*</span>
                                </label>
                                <select
                                    name="payment_method"
                                    id="checkout_payment_method"
                                    class="form-select rounded-pill py-3 @error('payment_method') is-invalid @enderror"
                                    required
                                >
                                    <option value="tunai" @selected($selectedPaymentMethod === 'tunai')>
                                        Tunai / Cash &mdash; dikonfirmasi admin
                                    </option>
                                    <option
                                        value="qris"
                                        @selected($selectedPaymentMethod === 'qris')
                                        @disabled(!$qrisAvailable)
                                    >
                                        QRIS Midtrans
                                        {{ $qrisAvailable
                                            ? '— bayar setelah order dibuat'
                                            : '— belum tersedia untuk total Rp0' }}
                                    </option>
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small id="checkoutPaymentHelp" class="text-soft d-block mt-2">
                                    {{ $selectedPaymentMethod === 'qris'
                                        ? 'Setelah order dibuat, halaman pembayaran QRIS Midtrans akan tersedia.'
                                        : ($qrisAvailable
                                            ? 'Pembayaran tunai akan diverifikasi oleh admin Quin Salon.'
                                            : 'Total Rp0 memerlukan konfirmasi admin dan tidak dapat dibayar melalui QRIS.') }}
                                </small>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                                <div>
                                    <h5 class="fw-bold text-brand-dark mb-1">Ketentuan Pesanan</h5>
                                    <small class="text-soft">Buka setiap bagian jika membutuhkan penjelasan lengkap.</small>
                                </div>
                                <span class="badge badge-soft-brand rounded-pill">
                                    {{ count($rentalTerms) }} ketentuan
                                </span>
                            </div>

                            <div class="accordion mb-4" id="rentalTermsAccordionCart">
                                @foreach($rentalTerms as $index => $term)
                                    <div class="accordion-item border-cream rounded-brand overflow-hidden mb-3">
                                        <h2 class="accordion-header" id="rentalTermCartHeading{{ $index }}">
                                            <button class="accordion-button {{ $index === 0 ? '' : 'collapsed' }}"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rentalTermCartCollapse{{ $index }}"
                                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                                    aria-controls="rentalTermCartCollapse{{ $index }}">
                                                {{ $term['title'] ?? 'Aturan Sewa' }}
                                            </button>
                                        </h2>

                                        <div id="rentalTermCartCollapse{{ $index }}"
                                             class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                             aria-labelledby="rentalTermCartHeading{{ $index }}"
                                             data-bs-parent="#rentalTermsAccordionCart">
                                            <div class="accordion-body text-soft small">
                                                {{ $term['description'] ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="form-check">
                                <input class="form-check-input @error('agree_terms') is-invalid @enderror"
                                       type="checkbox"
                                       name="agree_terms"
                                       value="1"
                                       id="agreeTermsCart"
                                       {{ old('agree_terms') ? 'checked' : '' }}
                                       required>

                                <label class="form-check-label" for="agreeTermsCart">
                                    {{ $rentalTermsService->snapshot()['accepted_label'] }}
                                </label>
                                @error('agree_terms')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="position-sticky" style="top: 100px;">
                        <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Ringkasan Pesanan
                                </span>

                                <h4 class="fw-bold text-brand-dark mb-3">
                                    Item Checkout
                                </h4>

                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    @if($rentalItemCount > 0)
                                        <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                            <i class="fa fa-shirt me-1"></i>{{ $rentalItemCount }} barang sewaan
                                        </span>
                                    @endif
                                    @if($serviceItemCount > 0)
                                        <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                            <i class="fa fa-wand-magic-sparkles me-1"></i>{{ $serviceItemCount }} jasa rias
                                        </span>
                                    @endif
                                </div>

                                <div class="vstack gap-3 mb-4">
                                    @foreach($cartItems as $cartItem)
                                        @php
                                            $item = $cartItem['item'];
                                            $variant = $cartItem['variant'] ?? null;
                                            $isService = (bool) ($cartItem['is_service'] ?? false);
                                            $itemImage = $item->img ? asset('img_item_upload/' . $item->img) : asset('img_item_upload/default.jpg');
                                        @endphp

                                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                                            <div class="d-flex gap-3">
                                                <div class="rounded-brand overflow-hidden bg-white flex-shrink-0">
                                                    <img src="{{ $itemImage }}"
                                                         alt="{{ $item->name }}"
                                                         width="64"
                                                         height="64"
                                                         class="object-fit-cover"
                                                         onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                </div>

                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between gap-2">
                                                        <h6 class="fw-bold text-brand-dark mb-1">
                                                            {{ $item->name }}
                                                        </h6>

                                                        <strong class="text-brand">
                                                            {{ $formatPrice($cartItem['total_price'] ?? 0) }}
                                                        </strong>
                                                    </div>

                                                    @if($isService)
                                                        <small class="text-soft d-block">
                                                            {{ ($cartItem['pricing_type'] ?? '') === \App\Support\MakeupServiceOptions::PRICING_PER_SESSION
                                                                ? '1 sesi'
                                                                : ($cartItem['quantity'].' orang') }}
                                                            × {{ $formatPrice($cartItem['price'] ?? 0) }}
                                                        </small>
                                                        <small class="text-soft d-block">
                                                            {{ \Carbon\Carbon::parse($cartItem['service_date'])->format('d-m-Y') }}
                                                            pukul {{ $cartItem['service_time'] }} WIB
                                                        </small>
                                                        <small class="text-soft d-block">
                                                            {{ \App\Support\MakeupServiceOptions::locationLabel($cartItem['service_location_type'] ?? null) }}
                                                        </small>
                                                        @if(!empty($cartItem['service_location_address']))
                                                            <small class="text-soft d-block">
                                                                {{ $cartItem['service_location_address'] }}
                                                            </small>
                                                        @endif
                                                        @if(!empty($cartItem['service_notes']))
                                                            <small class="text-soft d-block mt-1">
                                                                Catatan: {{ $cartItem['service_notes'] }}
                                                            </small>
                                                        @endif
                                                    @else
                                                        <small class="text-soft d-block">
                                                            {{ $cartItem['quantity'] }} item × {{ $formatPrice($cartItem['price'] ?? 0) }}
                                                            × {{ $cartItem['rental_periods'] ?? 1 }} periode
                                                        </small>
                                                        <small class="text-soft d-block">
                                                            {{ $cartItem['rental_days'] ?? 1 }} hari sewa;
                                                            maksimal 3 hari per periode
                                                        </small>
                                                    @endif

                                                    @if(!$isService && $variant)
                                                        <small class="text-soft d-block">
                                                            Varian:
                                                            {{ $variant->size ?? '-' }}
                                                            @if($variant->color)
                                                                / {{ $variant->color }}
                                                            @endif
                                                        </small>
                                                    @elseif(!$isService)
                                                        <small class="text-soft d-block">
                                                            Tanpa varian
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="bg-white border-cream rounded-brand p-3 mb-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-soft">Subtotal</span>
                                        <strong class="text-brand-dark">
                                            {{ $formatPrice($subtotal ?? 0) }}
                                        </strong>
                                    </div>

                                    <div class="d-flex justify-content-between">
                                        <span class="text-soft">Pajak</span>
                                        <strong class="text-brand-dark">
                                            {{ $formatPrice($quote['tax'] ?? 0) }}
                                        </strong>
                                    </div>

                                    @if((int) ($quote['deposit_total'] ?? 0) > 0)
                                        <div class="d-flex justify-content-between mt-2">
                                            <span class="text-soft">Deposit</span>
                                            <strong class="text-brand-dark">
                                                {{ $formatPrice($quote['deposit_total']) }}
                                            </strong>
                                        </div>
                                    @endif

                                    @if((int) ($quote['additional_fee'] ?? 0) > 0)
                                        <div class="d-flex justify-content-between mt-2">
                                            <span class="text-soft">Biaya tambahan</span>
                                            <strong class="text-brand-dark">
                                                {{ $formatPrice($quote['additional_fee']) }}
                                            </strong>
                                        </div>
                                    @endif

                                    @if((int) ($quote['delivery_fee'] ?? 0) > 0)
                                        <div class="d-flex justify-content-between mt-2">
                                            <span class="text-soft">Biaya pengiriman</span>
                                            <strong class="text-brand-dark">
                                                {{ $formatPrice($quote['delivery_fee']) }}
                                            </strong>
                                        </div>
                                    @endif

                                    @if((int) ($quote['discount_total'] ?? 0) > 0)
                                        <div class="d-flex justify-content-between mt-2">
                                            <span class="text-soft">Diskon</span>
                                            <strong class="text-success">
                                                -{{ $formatPrice($quote['discount_total']) }}
                                            </strong>
                                        </div>
                                    @endif

                                    <hr>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong class="text-brand-dark">Total</strong>
                                        <strong class="fs-4 text-brand">
                                            {{ $formatPrice($grandTotal) }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="alert alert-warning border-0 rounded-brand mb-4">
                                    <small>
                                        Setelah pesanan dibuat, sistem mengecek ulang
                                        {{ $hasRentalItems ? 'stok barang' : 'kapasitas jadwal rias' }},
                                        menyimpan persetujuan ketentuan, lalu membuat order dan pembayaran.
                                    </small>
                                </div>

                                <button type="submit" id="cartCheckoutSubmit" class="btn btn-brand rounded-pill w-100 py-3">
                                    <i class="fa fa-check-circle me-2"></i>Buat Pesanan
                                </button>

                                <a href="{{ route('cart.index') }}" class="btn btn-brand-outline rounded-pill w-100 py-3 mt-2">
                                    <i class="fa fa-arrow-left me-2"></i>Kembali ke Keranjang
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
                                    <strong class="text-brand-dark" id="checkoutEventPreview">
                                        {{ $eventDateValue ? \Carbon\Carbon::parse($eventDateValue)->format('d-m-Y') : '-' }}
                                    </strong>
                                </div>

                                @if($hasRentalItems)
                                    <div class="d-flex justify-content-between gap-3 mb-3">
                                        <span class="text-soft">Mulai sewa barang</span>
                                        <strong class="text-brand-dark" id="checkoutStartPreview">
                                            {{ $rentalStartValue ? \Carbon\Carbon::parse($rentalStartValue)->format('d-m-Y') : '-' }}
                                        </strong>
                                    </div>

                                    <div class="d-flex justify-content-between gap-3">
                                        <span class="text-soft">Selesai sewa barang</span>
                                        <strong class="text-brand-dark" id="checkoutEndPreview">
                                            {{ $rentalEndValue ? \Carbon\Carbon::parse($rentalEndValue)->format('d-m-Y') : '-' }}
                                        </strong>
                                    </div>
                                @endif

                                @if($hasServiceItems)
                                    <hr>
                                    @foreach(collect($cartItems)->where('is_service', true) as $serviceItem)
                                        <div class="mb-3">
                                            <strong class="text-brand-dark d-block">
                                                {{ $serviceItem['item']->name }}
                                            </strong>
                                            <small class="text-soft d-block">
                                                {{ \Carbon\Carbon::parse($serviceItem['service_date'])->format('d-m-Y') }}
                                                pukul {{ $serviceItem['service_time'] }} WIB
                                            </small>
                                            <small class="text-soft d-block">
                                                {{ $serviceItem['service_people_count'] }} orang ·
                                                {{ \App\Support\MakeupServiceOptions::locationLabel($serviceItem['service_location_type'] ?? null) }}
                                            </small>
                                            @if(!empty($serviceItem['service_location_address']))
                                                <small class="text-soft d-block">
                                                    {{ $serviceItem['service_location_address'] }}
                                                </small>
                                            @endif
                                        </div>
                                    @endforeach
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
    const eventDateInput = document.querySelector('input[name="event_date"]');
    const rentalStartInput = document.querySelector('input[name="rental_start"]');
    const rentalEndInput = document.querySelector('input[name="rental_end"]');
    const makeupDateInput = document.querySelector('input[name="makeup_date"]');
    const checkoutForm = document.getElementById('cartCheckoutForm');
    const checkoutSubmit = document.getElementById('cartCheckoutSubmit');
    const eventTypeInput = document.getElementById('cart_jenis_acara');
    const adatInput = document.getElementById('cart_kategori_adat');
    const genderInput = document.getElementById('checkout_gender');
    const makeupInput = document.getElementById('checkout_butuh_rias');
    const adatField = document.getElementById('checkoutAdatField');
    const genderField = document.getElementById('checkoutGenderField');
    const makeupField = document.getElementById('checkoutMakeupField');
    const paymentMethodInput = document.getElementById('checkout_payment_method');
    const paymentHelp = document.getElementById('checkoutPaymentHelp');
    const kategoriAdatRelevantEvents = @json(
        $formOptions['kategoriAdatRelevantEvents'] ?? []
    );
    const genderRelevantEvents = @json(
        $formOptions['genderRelevantEvents'] ?? []
    );
    const makeupRelevantEvents = @json(
        $formOptions['butuhRiasRelevantEvents'] ?? []
    );

    const eventPreview = document.getElementById('checkoutEventPreview');
    const startPreview = document.getElementById('checkoutStartPreview');
    const endPreview = document.getElementById('checkoutEndPreview');
    const latestServiceDate = eventDateInput?.dataset.serviceMinDate || '';
    const qrisAvailable = @json($qrisAvailable);

    function setPreview(element, value) {
        if (element) {
            element.textContent = formatDate(value);
        }
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        const parts = value.split('-');
        if (parts.length !== 3) {
            return value;
        }

        return `${parts[2]}-${parts[1]}-${parts[0]}`;
    }

    function syncCheckoutDates() {
        if (eventDateInput) {
            const minimumDates = [
                @json($todayDate),
                rentalStartInput?.value || '',
                latestServiceDate
            ].filter(Boolean).sort();
            eventDateInput.min = minimumDates[minimumDates.length - 1]
                || @json($todayDate);

            if (eventDateInput.value && eventDateInput.value < eventDateInput.min) {
                eventDateInput.value = eventDateInput.min;
            }
        }

        if (eventDateInput && rentalEndInput && eventDateInput.value) {
            rentalEndInput.min = eventDateInput.value;

            if (rentalEndInput.value && rentalEndInput.value < eventDateInput.value) {
                rentalEndInput.value = eventDateInput.value;
            }
        }

        if (rentalStartInput && rentalEndInput && rentalStartInput.value) {
            rentalEndInput.min = rentalStartInput.value;

            if (rentalEndInput.value && rentalEndInput.value < rentalStartInput.value) {
                rentalEndInput.value = rentalStartInput.value;
            }
        }

        if (eventDateInput && makeupDateInput && eventDateInput.value) {
            makeupDateInput.max = eventDateInput.value;
        }

        setPreview(eventPreview, eventDateInput ? eventDateInput.value : '');
        setPreview(startPreview, rentalStartInput ? rentalStartInput.value : '');
        setPreview(endPreview, rentalEndInput ? rentalEndInput.value : '');
    }

    function syncConditionalFields() {
        if (!eventTypeInput) {
            return;
        }

        const eventType = eventTypeInput.value;
        const usesAdat = kategoriAdatRelevantEvents.includes(eventType);
        const usesGender = genderRelevantEvents.includes(eventType);
        const usesMakeup = makeupRelevantEvents.includes(eventType);

        if (adatInput && adatField) {
            adatField.classList.toggle('d-none', !usesAdat);
            adatInput.required = usesAdat;
            if (!usesAdat) {
                adatInput.value = 'Tidak Ada';
            }
        }

        if (genderInput && genderField) {
            genderField.classList.toggle('d-none', !usesGender);
            genderInput.required = usesGender;
            if (!usesGender) {
                genderInput.value = 'Tidak Ditentukan';
            }
        }

        if (makeupInput && makeupField) {
            makeupField.classList.toggle('d-none', !usesMakeup);
            makeupInput.required = usesMakeup;
            if (!usesMakeup) {
                makeupInput.value = '0';
            }
        }
    }

    function syncPaymentHelp() {
        if (!paymentMethodInput || !paymentHelp) {
            return;
        }

        paymentHelp.textContent = paymentMethodInput.value === 'qris'
            ? 'Setelah order dibuat, halaman pembayaran QRIS Midtrans akan tersedia.'
            : (qrisAvailable
                ? 'Pembayaran tunai akan diverifikasi oleh admin Quin Salon.'
                : 'Total Rp0 memerlukan konfirmasi admin dan tidak dapat dibayar melalui QRIS.');
    }

    [eventDateInput, rentalStartInput, rentalEndInput, makeupDateInput].forEach(function (input) {
        if (input) {
            input.addEventListener('change', syncCheckoutDates);
            input.addEventListener('input', syncCheckoutDates);
        }
    });

    syncCheckoutDates();
    syncConditionalFields();
    syncPaymentHelp();
    eventTypeInput?.addEventListener('change', syncConditionalFields);
    paymentMethodInput?.addEventListener('change', syncPaymentHelp);

    if (checkoutForm && checkoutSubmit) {
        checkoutForm.addEventListener('submit', function () {
            checkoutSubmit.disabled = true;
            checkoutSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
        });
    }
});
</script>
@endsection
