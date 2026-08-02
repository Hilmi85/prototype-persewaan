@extends('admin.layouts.master')
@section('title', 'Kategori')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Data Kategori</h3>
            <p class="text-muted mb-0">
                Kelola kategori fleksibel untuk pakaian adat, pakaian
                karnaval, aksesoris, dan jasa rias.
            </p>
        </div>
        <div>
            <a href="{{ route('categories.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Tambah Kategori
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Daftar Kategori</h4>
            </div>

            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <x-admin.table-controls
                    :action="route('categories.index')"
                    :paginator="$categories"
                    search-placeholder="Nama atau deskripsi kategori"
                    search-id="categories-search"
                    per-page-id="categories-per-page"
                    filter-id="categories-filters"
                />

                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 80px;">No</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Item</th>
                                <th style="width: 180px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $index => $category)
                                <tr>
                                    <td>{{ $categories->firstItem() + $index }}</td>
                                    <td class="fw-semibold">{{ $category->cat_name }}</td>
                                    <td>{{ $category->description ?? '-' }}</td>
                                    <td>{{ $category->items_count }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('categories.edit', $category->id) }}" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form action="{{ route('categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-admin.table-empty
                                    colspan="5"
                                    message="Belum ada data kategori."
                                />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-admin.table-pagination :paginator="$categories" />
            </div>
        </div>
    </section>
</div>
@endsection
