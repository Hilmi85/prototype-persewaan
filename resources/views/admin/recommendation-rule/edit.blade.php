@extends('admin.layouts.master')

@section('title', 'Edit Rule Rekomendasi')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3>Edit Rule Rekomendasi</h3>

            <p class="text-muted mb-0">
                Perbarui kondisi IF, paket keluaran,
                prioritas, dan status rule.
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
                            Perubahan belum dapat disimpan.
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

        @if(!(bool) $recommendationRule->is_active)
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-circle me-1"></i>

                Rule ini sedang nonaktif dan tidak digunakan
                dalam proses rekomendasi customer.
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="card-title mb-1">
                            Form Edit Rule
                        </h4>

                        <p class="text-muted small mb-0">
                            {{ $recommendationRule->rule_code
                                ?: 'Kode rule belum tersedia' }}
                        </p>
                    </div>

                    @if((bool) $recommendationRule->is_active)
                        <span class="badge bg-success">
                            Aktif
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            Nonaktif
                        </span>
                    @endif
                </div>
            </div>

            <div class="card-body">
                <form
                    action="{{ route(
                        'recommendation-rules.update',
                        $recommendationRule->id
                    ) }}"
                    method="POST"
                >
                    @csrf
                    @method('PUT')

                    @include('admin.recommendation-rule._form')
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
