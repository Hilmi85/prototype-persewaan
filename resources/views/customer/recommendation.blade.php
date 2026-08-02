@extends('customer.layouts.master')

@section('title', 'Rekomendasi Paket - Quin Salon')

@section('content')
@php
    /**
     * Pilihan utama diterima dari:
     * RuleBasedRecommendationService::formOptions()
     * View tidak memiliki daftar enum sendiri agar admin, customer,
     * request validation, dan rule engine selalu memakai sumber yang sama.
     */
    $jenisAcaraList = collect($jenisAcaraOptions ?? [])
        ->filter()
        ->unique()
        ->values();

    $kategoriAdatList = collect($kategoriAdatOptions ?? [])
        ->filter()
        ->unique()
        ->values();

    $genderList = collect($genderOptions ?? [])
        ->filter()
        ->unique()
        ->values();

    $budgetList = collect($budgetOptions ?? [])
        ->filter()
        ->unique()
        ->values();

    /**
     * Tidak memberikan pilihan awal otomatis pada
     * kebutuhan rias agar customer benar-benar
     * menentukan kebutuhannya sendiri.
     */
    $selectedJenisAcara = (string) old(
        'jenis_acara',
        ''
    );

    $selectedKategoriAdat = (string) old(
        'kategori_adat',
        ''
    );

    $selectedGender = (string) old(
        'gender',
        ''
    );

    $selectedButuhRias = (string) old(
        'butuh_rias',
        ''
    );

    $selectedBudget = (string) old(
        'budget',
        ''
    );

    /**
     * Form hanya dapat digunakan apabila seluruh kelompok
     * pilihan utama tersedia.
     */
    $formReady =
        $jenisAcaraList->isNotEmpty()
        && $kategoriAdatList->isNotEmpty()
        && $genderList->isNotEmpty()
        && $budgetList->isNotEmpty();
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-gift me-2"></i>
                        Quin Salon • Rekomendasi Paket
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Temukan Paket yang Sesuai dengan Kebutuhan Acara Anda
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Isi kelima kriteria rekomendasi. Sistem akan
                        mencocokkannya dengan rule aktif sesuai urutan
                        prioritas, kemudian menampilkan paket dari database.
                    </p>

                    {{-- <div class="d-flex flex-wrap gap-2 mb-5">
                        <a
                            href="#form-rekomendasi"
                            class="btn btn-brand rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-arrow-down me-2"></i>
                            Mulai Rekomendasi
                        </a>

                        <a
                            href="{{ route('catalog') }}"
                            class="btn btn-ghost-light rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-shirt me-2"></i>
                            Lihat Katalog
                        </a>

                        <a
                            href="{{ route('cart.index') }}"
                            class="btn btn-cream rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-cart-shopping me-2"></i>
                            Keranjang
                        </a>
                    </div> --}}

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="5">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Input rule utama
                                </small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $jenisAcaraList->count() }}">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Pilihan acara
                                </small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $kategoriAdatList->count() }}">0</span>
                                </div>

                                <small class="text-white-muted">
                                    Kategori adat
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Alur Rekomendasi
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-4">
                            Cara Sistem Bekerja
                        </h3>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                1
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Customer memilih kebutuhan
                                </h6>

                                <p class="text-soft small mb-0">
                                    Adat dibaca untuk Pernikahan, sedangkan
                                    gender dibaca untuk Wisuda. Kebutuhan rias
                                    dipakai pada kedua rule tersebut.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                2
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Sistem mencocokkan rule aktif
                                </h6>

                                <p class="text-soft small mb-0">
                                    Rule dengan kondisi paling spesifik akan
                                    diprioritaskan sebelum rule yang lebih umum.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                3
                            </span>

                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">
                                    Paket yang tersedia ditampilkan
                                </h6>

                                <p class="text-soft small mb-0">
                                    Sistem memeriksa isi paket dan ketersediaan
                                    varian sebelum menampilkan hasil.
                                </p>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mb-0">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info text-brand mt-1"></i>

                                <div class="small text-soft">
                                    Apabila tidak ada rule utama yang sesuai,
                                    sistem dapat menggunakan rule default untuk
                                    menampilkan <strong>Paket Custom</strong>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section
    id="form-rekomendasi"
    class="container-fluid py-5 section-cream"
>
    <div class="container py-lg-4">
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

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="d-flex gap-3">
                    <i class="fa fa-circle-exclamation fs-4 mt-1"></i>

                    <div>
                        <strong>
                            Data rekomendasi belum lengkap.
                        </strong>

                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        @if(!$formReady)
            <div class="alert alert-warning border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <div class="d-flex gap-3">
                    <i class="fa fa-triangle-exclamation fs-4 mt-1"></i>

                    <div>
                        <strong>
                            Form rekomendasi belum dapat digunakan.
                        </strong>

                        <div class="small mt-1">
                            Pilihan kriteria belum tersedia secara lengkap.
                            Silakan hubungi admin Quin Salon.
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand h-100 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Panduan Pilihan
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-3">
                            Isi Sesuai Kebutuhan Acara
                        </h3>

                        <p class="text-soft lh-comfy mb-4">
                            Pilih informasi yang benar-benar sesuai dengan
                            kebutuhan Anda agar sistem dapat menemukan rule
                            yang paling tepat.
                        </p>

                        <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-calendar-check"></i>
                                </span>

                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">
                                        Jenis Acara
                                    </h6>

                                    <p class="text-soft small mb-0">
                                        Pilih acara utama, misalnya pernikahan,
                                        lamaran, wisuda, atau acara adat.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-palette"></i>
                                </span>

                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">
                                        Kategori Adat
                                    </h6>

                                    <p class="text-soft small mb-0">
                                        Pilih adat atau gaya busana yang ingin
                                        digunakan pada acara.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-user-group"></i>
                                </span>

                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">
                                        Gender dan Kebutuhan Rias
                                    </h6>

                                    <p class="text-soft small mb-0">
                                        Pilihan ini digunakan untuk menyesuaikan
                                        busana dan layanan rias dalam paket.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-money-bill-wave"></i>
                                </span>

                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">
                                        Budget
                                    </h6>

                                    <p class="text-soft small mb-0">
                                        Pilih kategori rendah, menengah, atau
                                        tinggi sesuai kemampuan anggaran.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-white border-cream rounded-brand mt-4 mb-0">
                            <div class="small text-soft">
                                <strong class="text-brand-dark">
                                    Catatan:
                                </strong>

                                Tanggal sewa, jumlah, identitas, alamat,
                                catatan, serta varian dipilih setelah paket
                                rekomendasi ditampilkan pada tahap checkout.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Form Rekomendasi
                                </span>

                                <h2 class="fw-bold text-brand-dark mb-2">
                                    Lengkapi Kebutuhan Acara
                                </h2>

                                <p class="text-soft mb-0">
                                    Form ini hanya menggunakan lima input rule.
                                    Kelimanya wajib diisi sebelum rekomendasi
                                    diproses.
                                </p>
                            </div>

                            <span class="btn btn-icon-soft rounded-circle align-self-start">
                                <i class="fa fa-wand-magic-sparkles"></i>
                            </span>
                        </div>

                        <form
                            id="recommendationForm"
                            action="{{ route('recommendation.process') }}"
                            method="POST"
                        >
                            @csrf

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label
                                        for="jenis_acara"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Jenis Acara
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="jenis_acara"
                                        id="jenis_acara"
                                        class="form-select rounded-pill py-3 @error('jenis_acara') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih jenis acara
                                        </option>

                                        @foreach($jenisAcaraList as $jenisAcara)
                                            <option
                                                value="{{ $jenisAcara }}"
                                                {{ $selectedJenisAcara === (string) $jenisAcara ? 'selected' : '' }}
                                            >
                                                {{ $jenisAcara }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('jenis_acara')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small class="text-soft d-block mt-2">
                                        Pilih acara utama yang akan dilaksanakan.
                                    </small>
                                </div>

                                <div
                                    class="col-md-6"
                                    id="kategoriAdatGroup"
                                >
                                    <label
                                        for="kategori_adat"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Kategori Adat
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="kategori_adat"
                                        id="kategori_adat"
                                        class="form-select rounded-pill py-3 @error('kategori_adat') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih kategori adat
                                        </option>

                                        @foreach($kategoriAdatList as $kategoriAdat)
                                            <option
                                                value="{{ $kategoriAdat }}"
                                                {{ $selectedKategoriAdat === (string) $kategoriAdat ? 'selected' : '' }}
                                            >
                                                {{ $kategoriAdat }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('kategori_adat')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small class="text-soft d-block mt-2">
                                        Kondisi ini digunakan pada rule
                                        Pernikahan, termasuk pemeriksaan adat Jawa.
                                    </small>
                                </div>

                                <div
                                    class="col-md-4"
                                    id="genderGroup"
                                >
                                    <label
                                        for="gender"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Gender
                                        <span class="text-danger">*</span>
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

                                        @foreach($genderList as $gender)
                                            <option
                                                value="{{ $gender }}"
                                                {{ $selectedGender === (string) $gender ? 'selected' : '' }}
                                            >
                                                {{ $gender }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('gender')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small class="text-soft d-block mt-2">
                                        Gender digunakan pada rule Wisuda.
                                    </small>
                                </div>

                                <div
                                    class="col-md-4"
                                    id="butuhRiasGroup"
                                >
                                    <label
                                        for="butuh_rias"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Kebutuhan Rias
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="butuh_rias"
                                        id="butuh_rias"
                                        class="form-select rounded-pill py-3 @error('butuh_rias') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih kebutuhan
                                        </option>

                                        <option
                                            value="1"
                                            {{ $selectedButuhRias === '1' ? 'selected' : '' }}
                                        >
                                            Ya, membutuhkan rias
                                        </option>

                                        <option
                                            value="0"
                                            {{ $selectedButuhRias === '0' ? 'selected' : '' }}
                                        >
                                            Tidak membutuhkan rias
                                        </option>
                                    </select>

                                    @error('butuh_rias')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                    <small class="text-soft d-block mt-2">
                                        Kebutuhan rias digunakan pada rule
                                        Pernikahan dan Wisuda.
                                    </small>
                                </div>

                                <div class="col-md-4">
                                    <label
                                        for="budget"
                                        class="form-label fw-bold text-brand-dark"
                                    >
                                        Budget
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="budget"
                                        id="budget"
                                        class="form-select rounded-pill py-3 @error('budget') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">
                                            Pilih budget
                                        </option>

                                        @foreach($budgetList as $budget)
                                            <option
                                                value="{{ $budget }}"
                                                {{ $selectedBudget === (string) $budget ? 'selected' : '' }}
                                            >
                                                {{ $budget }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('budget')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <div
                                        id="rulePreview"
                                        class="bg-cream-soft border-cream rounded-brand p-4"
                                    >
                                        <div class="d-flex gap-3 align-items-start">
                                            <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                                <i class="fa fa-eye"></i>
                                            </span>

                                            <div class="flex-grow-1">
                                                <h6 class="fw-bold text-brand-dark mb-2">
                                                    Ringkasan Kriteria
                                                </h6>

                                                <div
                                                    class="text-soft"
                                                    id="rulePreviewText"
                                                >
                                                    Lengkapi seluruh pilihan untuk
                                                    melihat ringkasan kebutuhan.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="d-flex flex-column flex-md-row gap-2">
                                        <button
                                            type="submit"
                                            id="recommendationSubmit"
                                            class="btn btn-brand rounded-pill px-5 py-3"
                                            {{ !$formReady ? 'disabled' : '' }}
                                        >
                                            <i class="fa fa-wand-magic-sparkles me-2"></i>

                                            <span id="recommendationSubmitText">
                                                Cari Rekomendasi
                                            </span>
                                        </button>

                                        <button
                                            type="reset"
                                            id="recommendationReset"
                                            class="btn btn-brand-outline rounded-pill px-5 py-3"
                                        >
                                            <i class="fa fa-rotate-left me-2"></i>
                                            Kosongkan Form
                                        </button>

                                        <a
                                            href="{{ route('home') }}"
                                            class="btn btn-brand-outline rounded-pill px-5 py-3"
                                        >
                                            <i class="fa fa-house me-2"></i>
                                            Beranda
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row g-3 mt-1 qs-stagger">
                    <div class="col-md-4">
                        <div class="card border-0 rounded-brand shadow-brand h-100">
                            <div class="card-body p-4">
                                <i class="fa fa-sliders text-brand fs-3 mb-3"></i>

                                <h6 class="fw-bold text-brand-dark mb-2">
                                    Input sederhana
                                </h6>

                                <p class="text-soft small mb-0">
                                    Customer mengisi tepat lima kriteria
                                    rekomendasi dalam satu form.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 rounded-brand shadow-brand h-100">
                            <div class="card-body p-4">
                                <i class="fa fa-gears text-brand fs-3 mb-3"></i>

                                <h6 class="fw-bold text-brand-dark mb-2">
                                    Berdasarkan rule aktif
                                </h6>

                                <p class="text-soft small mb-0">
                                    Hasil berasal dari aturan bisnis yang
                                    ditentukan admin Quin Salon.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 rounded-brand shadow-brand h-100">
                            <div class="card-body p-4">
                                <i class="fa fa-box-open text-brand fs-3 mb-3"></i>

                                <h6 class="fw-bold text-brand-dark mb-2">
                                    Ketersediaan diperiksa
                                </h6>

                                <p class="text-soft small mb-0">
                                    Paket ditampilkan setelah isi wajibnya
                                    dinyatakan tersedia.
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

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('recommendationForm');
    const jenisAcara = document.getElementById('jenis_acara');
    const kategoriAdat = document.getElementById('kategori_adat');
    const gender = document.getElementById('gender');
    const butuhRias = document.getElementById('butuh_rias');
    const budget = document.getElementById('budget');

    const previewText = document.getElementById('rulePreviewText');
    const resetButton = document.getElementById('recommendationReset');
    const submitButton = document.getElementById('recommendationSubmit');
    const submitText = document.getElementById('recommendationSubmitText');

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function createBadge(label, value) {
        return (
            '<span class="badge badge-soft-brand rounded-pill px-3 py-2 me-1 mb-1">' +
                escapeHtml(label) +
                ': ' +
                escapeHtml(value) +
            '</span>'
        );
    }

    function selectedText(element) {
        if (!element || !element.value) {
            return null;
        }

        const selectedOption =
            element.options[element.selectedIndex];

        return selectedOption
            ? selectedOption.text.trim()
            : element.value;
    }

    function updatePreview() {
        if (!previewText) {
            return;
        }

        const values = {
            acara: selectedText(jenisAcara),
            adat: selectedText(kategoriAdat),
            gender: selectedText(gender),
            rias: selectedText(butuhRias),
            budget: selectedText(budget),
        };

        const completed = Object.values(values)
            .filter(function (value) {
                return Boolean(value);
            })
            .length;

        if (completed === 0) {
            previewText.innerHTML =
                'Lengkapi seluruh pilihan untuk melihat ringkasan kebutuhan.';

            return;
        }

        let previewHtml =
            '<div class="d-flex flex-wrap">';

        if (values.acara) {
            previewHtml += createBadge(
                'Acara',
                values.acara
            );
        }

        if (values.adat) {
            previewHtml += createBadge(
                'Adat',
                values.adat
            );
        }

        if (values.gender) {
            previewHtml += createBadge(
                'Gender',
                values.gender
            );
        }

        if (values.rias) {
            previewHtml += createBadge(
                'Rias',
                values.rias
            );
        }

        if (values.budget) {
            previewHtml += createBadge(
                'Budget',
                values.budget
            );
        }

        previewHtml += '</div>';

        previewHtml +=
            '<small class="text-soft d-block mt-2">' +
                completed +
                ' dari 5 kriteria telah dipilih.' +
            '</small>';

        previewText.innerHTML = previewHtml;
    }

    [
        jenisAcara,
        kategoriAdat,
        gender,
        butuhRias,
        budget
    ].forEach(function (element) {
        if (element) {
            element.addEventListener(
                'change',
                function () {
                    updatePreview();
                }
            );
        }
    });

    if (resetButton) {
        resetButton.addEventListener(
            'click',
            function () {
                window.setTimeout(
                    function () {
                        updatePreview();
                    },
                    0
                );
            }
        );
    }

    if (form) {
        form.addEventListener(
            'submit',
            function () {
                if (!submitButton) {
                    return;
                }

                submitButton.disabled = true;

                if (submitText) {
                    submitText.textContent =
                        'Memproses Rekomendasi...';
                }
            }
        );
    }

    updatePreview();
});
</script>
@endsection
