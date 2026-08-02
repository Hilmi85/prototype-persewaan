@extends('admin.layouts.master')
@section('title', 'Edit Paket Persewaan')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3>Edit Paket Persewaan</h3>
        <p class="text-muted mb-0">Perubahan harga berlaku untuk transaksi baru; transaksi lama tetap memakai snapshot.</p>
    </div>
    <a href="{{ route('bundles.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="page-content">
<section class="section">
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Data belum valid.</strong>
            <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('bundles.update', $bundle) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.bundle._form', ['submitLabel' => 'Perbarui Paket'])
    </form>
</section>
</div>
@endsection
