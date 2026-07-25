@extends('admin.layouts.master')

@section('title', 'Tambah Rule Rekomendasi')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3>Tambah Rule Rekomendasi</h3>

            <p class="text-muted mb-0">
                Tambahkan aturan IF-THEN untuk menghasilkan
                rekomendasi paket bundling.
            </p>
        </div>

        <a
            href="{{ route('recommendation-rules.index') }}"
            class="btn btn-secondary"
        >
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>
</div>

<div class="page-content">
    <section class="section">
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="d-flex gap-3">
                    <i class="bi bi-exclamation-triangle fs-4"></i>

                    <div>
                        <strong>
                            Rule belum dapat disimpan.
                        </strong>

                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-1">
                    Form Rule Baru
                </h4>

                <p class="text-muted small mb-0">
                    Kondisi utama terdiri dari jenis acara,
                    kategori adat, gender, kebutuhan rias,
                    dan budget.
                </p>
            </div>

            <div class="card-body">
                <form
                    action="{{ route('recommendation-rules.store') }}"
                    method="POST"
                >
                    @csrf

                    @include('admin.recommendation-rule._form')
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
