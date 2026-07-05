@extends('customer.layouts.master')

@section('title', 'Rekomendasi Paket - Quin Salon')

@section('content')
@php
    $jenisAcaraList = collect($jenisAcaraOptions ?? [
        'Pernikahan',
        'Lamaran',
        'Wisuda',
        'Photoshoot',
        'Acara Adat'
    ])->filter()->unique()->values();

    $kategoriAdatList = collect($kategoriAdatOptions ?? [
        'Jawa',
        'Sunda',
        'Bali',
        'Minang',
        'Modern'
    ])->filter()->unique()->values();

    $genderList = collect($genderOptions ?? [
        'Laki-laki',
        'Perempuan',
        'Unisex'
    ])->filter()->unique()->values();

    $budgetList = collect($budgetOptions ?? [
        'Rendah',
        'Sedang',
        'Tinggi'
    ])->filter()->unique()->values();

    $selectedJenisAcara = old('jenis_acara');
    $selectedKategoriAdat = old('kategori_adat');
    $selectedGender = old('gender');
    $selectedBudget = old('budget');
    $selectedButuhRias = old('butuh_rias', '1');
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-gift me-2"></i>Quin Salon • Rekomendasi Paket
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Temukan Paket yang Paling Cocok untuk Acara Anda
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Isi kebutuhan acara, lalu sistem akan mencocokkan data tersebut dengan rule aktif dan paket yang tersedia.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#form-rekomendasi" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Mulai Rekomendasi
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Lihat Katalog
                        </a>

                        <a href="{{ route('cart.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-cart-shopping me-2"></i>Keranjang
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="5">0</span>
                                </div>
                                <small class="text-white-muted">Kriteria utama</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $jenisAcaraList->count() }}">0</span>+
                                </div>
                                <small class="text-white-muted">Pilihan acara</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $kategoriAdatList->count() }}">0</span>+
                                </div>
                                <small class="text-white-muted">Kategori adat</small>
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
                            Sistem Rule Based
                        </h3>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">1</span>
                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">User mengisi kriteria</h6>
                                <p class="text-soft small mb-0">
                                    Jenis acara, kategori adat, gender, kebutuhan rias, dan budget.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">2</span>
                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">Sistem mencari rule</h6>
                                <p class="text-soft small mb-0">
                                    Input customer dicocokkan dengan rule rekomendasi dan paket aktif.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-4">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">3</span>
                            <div>
                                <h6 class="fw-bold text-brand-dark mb-1">Paket ditampilkan</h6>
                                <p class="text-soft small mb-0">
                                    Customer diarahkan untuk melihat detail paket lalu lanjut checkout.
                                </p>
                            </div>
                        </div>

                        <div class="alert bg-cream-soft border-cream rounded-brand mb-0">
                            <div class="d-flex gap-3">
                                <i class="fa fa-circle-info text-brand mt-1"></i>
                                <div class="small text-soft">
                                    Field tetap mengikuti backend lama:
                                    <strong>jenis_acara</strong>, <strong>kategori_adat</strong>,
                                    <strong>gender</strong>, <strong>butuh_rias</strong>, dan <strong>budget</strong>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="form-rekomendasi" class="container-fluid py-5 section-cream">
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
                <div class="d-flex gap-3">
                    <i class="fa fa-circle-exclamation fs-4 mt-1"></i>
                    <div>
                        <strong>Data belum lengkap.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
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
                            Pilih data yang paling mendekati kebutuhan customer. Semakin sesuai input dengan data admin, semakin tepat hasil rekomendasinya.
                        </p>

                        <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-calendar-check"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">Jenis Acara</h6>
                                    <p class="text-soft small mb-0">Contoh: Pernikahan, Lamaran, Wisuda, Photoshoot, atau Acara Adat.</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-3 mb-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-palette"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">Kategori Adat</h6>
                                    <p class="text-soft small mb-0">Pilih adat atau gaya busana yang tersedia pada rule atau bundle.</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                            <div class="d-flex gap-3">
                                <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                    <i class="fa fa-money-bill-wave"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold text-brand-dark mb-1">Budget</h6>
                                    <p class="text-soft small mb-0">Pilih Rendah, Sedang, atau Tinggi sesuai kebutuhan customer.</p>
                                </div>
                            </div>
                        </div>

                        <div class="alert bg-white border-cream rounded-brand mt-4 mb-0">
                            <div class="small text-soft">
                                <strong class="text-brand-dark">Tips:</strong>
                                Jika belum yakin, pilih kategori yang paling umum. Sistem tetap mencari bundle terdekat jika tidak ada rule yang cocok.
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
                                    Sistem akan membaca pilihan berikut untuk mencari paket yang paling cocok.
                                </p>
                            </div>

                            <span class="btn btn-icon-soft rounded-circle align-self-start">
                                <i class="fa fa-wand-magic-sparkles"></i>
                            </span>
                        </div>

                        <form action="{{ route('recommendation.process') }}" method="POST">
                            @csrf

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label for="jenis_acara" class="form-label fw-bold text-brand-dark">
                                        Jenis Acara <span class="text-danger">*</span>
                                    </label>
                                    <select name="jenis_acara" id="jenis_acara" class="form-select rounded-pill py-3" required>
                                        <option value="">Pilih jenis acara</option>
                                        @foreach($jenisAcaraList as $jenisAcara)
                                            <option value="{{ $jenisAcara }}" {{ $selectedJenisAcara == $jenisAcara ? 'selected' : '' }}>
                                                {{ $jenisAcara }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-soft d-block mt-2">Pilih acara utama yang akan dihadiri.</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="kategori_adat" class="form-label fw-bold text-brand-dark">
                                        Kategori Adat <span class="text-danger">*</span>
                                    </label>
                                    <select name="kategori_adat" id="kategori_adat" class="form-select rounded-pill py-3" required>
                                        <option value="">Pilih kategori adat</option>
                                        @foreach($kategoriAdatList as $kategoriAdat)
                                            <option value="{{ $kategoriAdat }}" {{ $selectedKategoriAdat == $kategoriAdat ? 'selected' : '' }}>
                                                {{ $kategoriAdat }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-soft d-block mt-2">Pilih adat atau gaya yang paling sesuai.</small>
                                </div>

                                <div class="col-md-4">
                                    <label for="gender" class="form-label fw-bold text-brand-dark">
                                        Gender <span class="text-danger">*</span>
                                    </label>
                                    <select name="gender" id="gender" class="form-select rounded-pill py-3" required>
                                        <option value="">Pilih gender</option>
                                        @foreach($genderList as $gender)
                                            <option value="{{ $gender }}" {{ $selectedGender == $gender ? 'selected' : '' }}>
                                                {{ $gender }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label for="butuh_rias" class="form-label fw-bold text-brand-dark">
                                        Butuh Rias? <span class="text-danger">*</span>
                                    </label>
                                    <select name="butuh_rias" id="butuh_rias" class="form-select rounded-pill py-3" required>
                                        <option value="1" {{ $selectedButuhRias == '1' ? 'selected' : '' }}>Ya, butuh rias</option>
                                        <option value="0" {{ $selectedButuhRias == '0' ? 'selected' : '' }}>Tidak</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label for="budget" class="form-label fw-bold text-brand-dark">
                                        Budget <span class="text-danger">*</span>
                                    </label>
                                    <select name="budget" id="budget" class="form-select rounded-pill py-3" required>
                                        <option value="">Pilih budget</option>
                                        @foreach($budgetList as $budget)
                                            <option value="{{ $budget }}" {{ $selectedBudget == $budget ? 'selected' : '' }}>
                                                {{ $budget }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div id="rulePreview" class="bg-cream-soft border-cream rounded-brand p-4">
                                        <div class="d-flex gap-3 align-items-start">
                                            <span class="btn btn-icon-soft rounded-circle flex-shrink-0">
                                                <i class="fa fa-eye"></i>
                                            </span>

                                            <div>
                                                <h6 class="fw-bold text-brand-dark mb-2">Preview Kriteria</h6>
                                                <p class="text-soft mb-0" id="rulePreviewText">
                                                    Pilih kebutuhan acara untuk melihat ringkasan kriteria rekomendasi.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="d-flex flex-column flex-md-row gap-2">
                                        <button type="submit" class="btn btn-brand rounded-pill px-5 py-3">
                                            <i class="fa fa-wand-magic-sparkles me-2"></i>Cari Rekomendasi
                                        </button>

                                        <a href="{{ route('home') }}" class="btn btn-brand-outline rounded-pill px-5 py-3">
                                            <i class="fa fa-arrow-left me-2"></i>Kembali ke Beranda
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
                                <h6 class="fw-bold text-brand-dark mb-2">Input sederhana</h6>
                                <p class="text-soft small mb-0">Customer cukup memilih lima data utama.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 rounded-brand shadow-brand h-100">
                            <div class="card-body p-4">
                                <i class="fa fa-gears text-brand fs-3 mb-3"></i>
                                <h6 class="fw-bold text-brand-dark mb-2">Rule aktif</h6>
                                <p class="text-soft small mb-0">Sistem mencocokkan input dengan aturan admin.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 rounded-brand shadow-brand h-100">
                            <div class="card-body p-4">
                                <i class="fa fa-box-open text-brand fs-3 mb-3"></i>
                                <h6 class="fw-bold text-brand-dark mb-2">Paket sesuai</h6>
                                <p class="text-soft small mb-0">Jika tidak exact, sistem mencari paket paling mendekati.</p>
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
    const jenisAcara = document.getElementById('jenis_acara');
    const kategoriAdat = document.getElementById('kategori_adat');
    const gender = document.getElementById('gender');
    const butuhRias = document.getElementById('butuh_rias');
    const budget = document.getElementById('budget');
    const previewText = document.getElementById('rulePreviewText');

    function valueOrDash(element) {
        return element && element.value ? element.value : '-';
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function badge(value) {
        return '<span class="badge badge-soft-brand rounded-pill px-3 py-2 me-1 mb-1">' + escapeHtml(value) + '</span>';
    }

    function updatePreview() {
        if (!previewText) {
            return;
        }

        const riasLabel = butuhRias && butuhRias.value === '1' ? 'Butuh rias' : 'Tanpa rias';

        previewText.innerHTML =
            badge(valueOrDash(jenisAcara)) +
            badge(valueOrDash(kategoriAdat)) +
            badge(valueOrDash(gender)) +
            badge(riasLabel) +
            badge('Budget ' + valueOrDash(budget));
    }

    [jenisAcara, kategoriAdat, gender, butuhRias, budget].forEach(function (element) {
        if (element) {
            element.addEventListener('change', updatePreview);
        }
    });

    updatePreview();
});
</script>
@endsection
