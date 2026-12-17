@extends('admin.layouts.master')
@section('title', 'Data Item')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Data Item</h3>
            <p class="text-muted mb-0">
                Kelola seluruh pakaian, termasuk pakaian adat dan karnaval,
                aksesoris, serta jasa rias.
            </p>
        </div>
        <div>
            <a href="{{ route('items.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Tambah Item
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Daftar Item</h4>
            </div>

            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <x-admin.table-controls
                    :action="route('items.index')"
                    :paginator="$items"
                    search-placeholder="Nama, kategori, tema, atau deskripsi"
                    search-id="items-search"
                    per-page-id="items-per-page"
                    filter-id="items-filters"
                >
                    <div class="admin-table-filter-field">
                        <label for="items-category" class="form-label">
                            Kategori
                        </label>
                        <select
                            id="items-category"
                            name="category_id"
                            class="form-select"
                        >
                            <option value="">Semua kategori</option>
                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected((int) request('category_id') === (int) $category->id)
                                >
                                    {{ $category->cat_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-table-filter-field">
                        <label for="items-type" class="form-label">
                            Jenis
                        </label>
                        <select
                            id="items-type"
                            name="item_type"
                            class="form-select"
                        >
                            <option value="">Semua jenis</option>
                            @foreach($itemTypeOptions as $value => $label)
                                <option
                                    value="{{ $value }}"
                                    @selected(request('item_type') === $value)
                                >
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-table-filter-field">
                        <label for="items-status" class="form-label">
                            Status
                        </label>
                        <select
                            id="items-status"
                            name="is_active"
                            class="form-select"
                        >
                            <option value="">Semua status</option>
                            <option value="1" @selected(request('is_active') === '1')>
                                Aktif
                            </option>
                            <option value="0" @selected(request('is_active') === '0')>
                                Tidak Aktif
                            </option>
                        </select>
                    </div>
                </x-admin.table-controls>

                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Gambar</th>
                                <th>Nama Item</th>
                                <th>Kategori</th>
                                <th>Jenis</th>
                                <th>Tema / Adat</th>
                                <th>Gender</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th style="width: 180px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $index => $item)
                                <tr>
                                    <td>{{ $items->firstItem() + $index }}</td>
                                    <td>
                                        <img src="{{ $item->image_url }}"
                                             alt="{{ $item->name }}"
                                             width="60"
                                             height="60"
                                             style="object-fit: cover; border-radius: 10px;"
                                             loading="lazy"
                                             decoding="async"
                                             onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                    </td>
                                    <td class="fw-semibold">{{ $item->name }}</td>
                                    <td>{{ $item->category->cat_name ?? '-' }}</td>
                                    <td>
                                        {{ \App\Support\ItemOptions::label($item->item_type) }}
                                        @if(\App\Support\ItemOptions::isService($item->item_type))
                                            <small class="text-muted d-block">
                                                {{ $item->service_duration_minutes ?: 90 }} menit ·
                                                kapasitas {{ $item->service_slot_capacity ?: 1 }} orang
                                            </small>
                                        @endif
                                    </td>
                                    <td>{{ $item->adat_category ?? '-' }}</td>
                                    <td>{{ $item->gender ?? '-' }}</td>
                                    <td>
                                        Rp{{ number_format($item->price, 0, ',', '.') }}
                                        @if(\App\Support\ItemOptions::isService($item->item_type))
                                            <small class="text-muted d-block">
                                                {{ \App\Support\MakeupServiceOptions::pricingLabel($item->service_pricing_type) }}
                                            </small>
                                        @else
                                            <small class="text-muted d-block">Harga dasar per 3 hari</small>
                                        @endif
                                    </td>
                                    <td style="min-width: 180px;">
                                        <x-admin.active-status
                                            :active="$item->is_active"
                                            active-description="Ditampilkan kepada pelanggan."
                                            inactive-description="Disembunyikan dari pelanggan."
                                        />
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('items.edit', $item->id) }}" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            @php
                                                $willActivate = ! (bool) $item->is_active;
                                                $statusAction = $willActivate ? 'Aktifkan' : 'Nonaktifkan';
                                            @endphp

                                            <form
                                                action="{{ route('items.updateStatus', $item->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('{{ $statusAction }} item ini?')"
                                            >
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm {{ $willActivate ? 'btn-success' : 'btn-secondary' }}"
                                                    title="{{ $statusAction }} item"
                                                >
                                                    <i class="bi {{ $willActivate ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>
                                                    {{ $statusAction }}
                                                </button>
                                            </form>

                                            <form action="{{ route('items.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus item ini?')">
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
                                    colspan="10"
                                    message="Belum ada data item."
                                />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-admin.table-pagination :paginator="$items" />
            </div>
        </div>
    </section>
</div>
@endsection
