@extends('admin.layouts.master')
@section('title', 'Data Item Variant & Stok')

@section('content')
@php
    $summary = $stockSummary ?? [
        'total_variants' => $variants->count(),
        'active_variants' => $variants->where('is_active', true)->count(),
        'total_stock' => $variants->sum('stock'),
        'available_stock' => $variants->sum(fn ($variant) => min((int) ($variant->stock ?? 0), (int) ($variant->available_stock ?? 0))),
        'reserved_today_stock' => $variants->sum(fn ($variant) => (int) ($variant->reserved_today ?? 0)),
        'available_today_stock' => $variants->sum(fn ($variant) => (int) ($variant->effective_available_today ?? $variant->available_stock ?? 0)),
        'held_stock' => $variants->sum(fn ($variant) => max(0, (int) ($variant->stock ?? 0) - (int) ($variant->available_stock ?? 0))),
        'empty_stock' => $variants->filter(fn ($variant) => (int) ($variant->effective_available_today ?? $variant->available_stock ?? 0) <= 0)->count(),
    ];
@endphp

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Data Item Variant & Stok</h3>
            <p class="text-muted mb-0">
                Kelola ukuran, warna, harga, stok total, dan stok tersedia setiap produk.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('item-variants.stockHistory') }}" class="btn btn-outline-primary">
                <i class="bi bi-clock-history me-1"></i>Histori Stok
            </a>

            <a href="{{ route('item-variants.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Tambah Varian
            </a>
        </div>
    </div>
</div>

<div class="page-content">
<section class="section">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Update stok gagal.</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block">Total Varian</small>
                            <h4 class="mb-0">{{ number_format($summary['total_variants'] ?? 0, 0, ',', '.') }}</h4>
                        </div>
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                        </div>
                    </div>
                    <small class="text-muted">{{ number_format($summary['active_variants'] ?? 0, 0, ',', '.') }} varian aktif</small>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block">Stok Total</small>
                            <h4 class="mb-0">{{ number_format($summary['total_stock'] ?? 0, 0, ',', '.') }}</h4>
                        </div>
                        <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                    <small class="text-muted">Seluruh stok fisik terdata</small>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block">Stok Tersedia</small>
                            <h4 class="mb-0">{{ number_format($summary['available_stock'] ?? 0, 0, ',', '.') }}</h4>
                        </div>
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                    </div>
                    <small class="text-muted">Bisa dipesan pelanggan</small>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block">Sedang Tersewa/Dipesan</small>
                            <h4 class="mb-0">{{ number_format($summary['reserved_today_stock'] ?? 0, 0, ',', '.') }}</h4>
                        </div>
                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                    <small class="text-muted">{{ number_format($summary['available_today_stock'] ?? 0, 0, ',', '.') }} stok tersedia hari ini varian habis</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h4 class="card-title mb-1">Daftar Varian Item</h4>
                    <p class="text-muted mb-0">
                        Gunakan tombol <strong>Update Stok</strong> untuk menambah, mengurangi, atau mengatur ulang stok produk.
                    </p>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="alert alert-light border">
                <strong>Catatan stok:</strong>
                <ul class="mb-0 mt-2">
                    <li><strong>Stok Total</strong> adalah jumlah fisik produk yang dimiliki salon.</li>
                    <li><strong>Stok Siap Sewa</strong> adalah stok fisik yang boleh dipakai untuk menerima booking.</li>
                    <li><strong>Booking aktif</strong> tidak mengurangi stok secara global, tetapi dihitung berdasarkan tanggal sewa.</li>
                    <li><strong>Histori stok</strong> akan mencatat perubahan stok manual dan pengembalian barang.</li>
                </ul>
            </div>

            <x-admin.table-controls
                :action="route('item-variants.index')"
                :paginator="$variants"
                search-placeholder="Item, SKU, ukuran, atau warna"
                search-id="variants-search"
                per-page-id="variants-per-page"
                filter-id="variants-filters"
            >
                <div class="admin-table-filter-field">
                    <label for="variants-stock" class="form-label">
                        Kondisi Stok
                    </label>
                    <select
                        id="variants-stock"
                        name="stock_status"
                        class="form-select"
                    >
                        <option value="">Semua stok</option>
                        <option value="available" @selected(request('stock_status') === 'available')>
                            Masih tersedia
                        </option>
                        <option value="empty" @selected(request('stock_status') === 'empty')>
                            Stok kosong
                        </option>
                        <option value="held" @selected(request('stock_status') === 'held')>
                            Ada stok ditahan
                        </option>
                    </select>
                </div>

                <div class="admin-table-filter-field">
                    <label for="variants-status" class="form-label">
                        Status
                    </label>
                    <select
                        id="variants-status"
                        name="is_active"
                        class="form-select"
                    >
                        <option value="">Semua status</option>
                        <option value="1" @selected(request('is_active') === '1')>
                            Aktif
                        </option>
                        <option value="0" @selected(request('is_active') === '0')>
                            Nonaktif
                        </option>
                    </select>
                </div>
            </x-admin.table-controls>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Item</th>
                            <th>Varian</th>
                            <th>Stok</th>
                            <th>Harga per 3 Hari</th>
                            <th>Status</th>
                            <th style="width: 230px;">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($variants as $index => $variant)
                            @php
                                $item = $variant->item;
                                $totalStock = (int) ($variant->stock ?? 0);
                                $availableStock = (int) ($variant->available_stock ?? 0);
                                $reservedToday = (int) ($variant->reserved_today ?? 0);
                                $availableToday = (int) ($variant->effective_available_today ?? max(0, min($totalStock, $availableStock) - $reservedToday));
                                $heldStock = max(0, $totalStock - $availableStock);

                                /*
                                |--------------------------------------------------------------------------
                                | Backward compatibility variable
                                |--------------------------------------------------------------------------
                                | Variabel ini ditambahkan agar bagian view lama yang masih memakai
                                | $bookedStock tidak error. Secara konsep baru, bookedStock = booking aktif hari ini.
                                */
                                $bookedStock = $reservedToday;

                                $stockPercent = $totalStock > 0 ? min(100, round(($availableToday / $totalStock) * 100)) : 0;
                                $stockBadge = $availableToday <= 0 ? 'danger' : ($availableToday <= 2 ? 'warning text-dark' : 'success');
                                $stockLabel = $availableToday <= 0 ? 'Habis Hari Ini' : ($availableToday <= 2 ? 'Menipis Hari Ini' : 'Tersedia Hari Ini');
                            @endphp

                            <tr>
                                <td>{{ $variants->firstItem() + $index }}</td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $item->name ?? '-' }}
                                    </div>

                                    <small class="text-muted">
                                        {{ $item->category->cat_name ?? '-' }}
                                        @if($item?->item_type)
                                            • {{ \App\Support\ItemOptions::label($item->item_type) }}
                                        @endif
                                    </small>
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $variant->size ?? '-' }}
                                        @if($variant->color)
                                            / {{ $variant->color }}
                                        @endif
                                    </div>

                                    <small class="text-muted">
                                        SKU: {{ $variant->sku_code ?? '-' }}
                                    </small>
                                </td>

                                <td style="min-width: 220px;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold">
                                            {{ $availableToday }} tersedia hari ini
                                        </span>
                                        <span class="text-muted">
                                            / {{ $totalStock }} total
                                        </span>
                                    </div>

                                    <div class="progress mb-2" style="height: 8px;">
                                        <div class="progress-bar bg-{{ str_contains($stockBadge, 'warning') ? 'warning' : $stockBadge }}"
                                            role="progressbar"
                                            style="width: {{ $stockPercent }}%;"
                                            aria-valuenow="{{ $stockPercent }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"></div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge bg-{{ $stockBadge }}">{{ $stockLabel }}</span>

                                        @if($reservedToday > 0)
                                            <span class="badge bg-info">{{ $reservedToday }} booking hari ini</span>
                                        @endif

                                        @if($heldStock > 0)
                                            <span class="badge bg-secondary">{{ $heldStock }} tidak siap sewa</span>
                                        @endif
                                    </div>

                                    <small class="text-muted d-block mt-1">
                                        Siap sewa global: {{ $availableStock }}
                                    </small>
                                </td>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold">
                                            {{ $availableStock }} tersedia
                                        </span>
                                        <span class="text-muted">
                                            / {{ $totalStock }} total
                                        </span>
                                    </div>

                                    <div class="progress mb-2" style="height: 8px;">
                                        <div class="progress-bar bg-{{ str_contains($stockBadge, 'warning') ? 'warning' : $stockBadge }}"
                                             role="progressbar"
                                             style="width: {{ $stockPercent }}%;"
                                             aria-valuenow="{{ $stockPercent }}"
                                             aria-valuemin="0"
                                             aria-valuemax="100"></div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge bg-{{ $stockBadge }}">{{ $stockLabel }}</span>
                                        @if($bookedStock > 0)
                                            <span class="badge bg-info">{{ $bookedStock }} tersewa/dipesan</span>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    Rp{{ number_format($variant->daily_price ?? 0, 0, ',', '.') }}
                                </td>

                                <td>
                                    @if($variant->is_active)
                                        <span class="badge bg-primary">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button"
                                                class="btn btn-sm btn-success"
                                                data-bs-toggle="modal"
                                                data-bs-target="#stockModal{{ $variant->id }}">
                                            <i class="bi bi-box-seam me-1"></i>Update Stok
                                        </button>

                                        <a href="{{ route('item-variants.edit', $variant->id) }}" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form action="{{ route('item-variants.destroy', $variant->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus varian ini?')">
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
                                colspan="7"
                                message="Belum ada varian item."
                            />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-admin.table-pagination :paginator="$variants" />

            @foreach($variants as $variant)
                @php
                    $item = $variant->item;
                    $totalStock = (int) ($variant->stock ?? 0);
                    $availableStock = (int) ($variant->available_stock ?? 0);
                    $bookedStock = max(0, $totalStock - $availableStock);
                @endphp

                <div class="modal fade" id="stockModal{{ $variant->id }}" tabindex="-1" aria-labelledby="stockModalLabel{{ $variant->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form action="{{ route('item-variants.updateStock', $variant->id) }}" method="POST">
                                @csrf
                                @method('PATCH')

                                <div class="modal-header">
                                    <h5 class="modal-title" id="stockModalLabel{{ $variant->id }}">
                                        Update Stok Varian
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <div class="modal-body">
                                    <div class="alert alert-light border">
                                        <div class="fw-semibold mb-1">{{ $item->name ?? '-' }}</div>
                                        <small class="text-muted">
                                            Varian: {{ $variant->size ?? '-' }}{{ $variant->color ? ' / ' . $variant->color : '' }}<br>
                                            Stok tersedia saat ini: <strong>{{ $availableStock }}</strong> dari <strong>{{ $totalStock }}</strong> total.
                                            @if($bookedStock > 0)
                                                <br>Sedang tersewa/dipesan: <strong>{{ $bookedStock }}</strong>.
                                            @endif
                                        </small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Aksi Stok <span class="text-danger">*</span></label>
                                        <select name="stock_action" class="form-select" required>
                                            <option value="add">Tambah Stok Masuk</option>
                                            <option value="reduce">Kurangi Stok Rusak/Hilang</option>
                                            <option value="set_total">Atur Stok Total Menjadi</option>
                                            <option value="set_available">Atur Stok Tersedia Menjadi</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                                        <input type="number" name="quantity" class="form-control" min="0" value="1" required>
                                        <small class="text-muted">
                                            Jika memilih "Atur", angka ini menjadi nilai stok baru.
                                            Jika memilih "Tambah/Kurangi", angka ini menjadi jumlah perubahan stok.
                                        </small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Catatan</label>
                                        <textarea name="notes"
                                                class="form-control"
                                                rows="3"
                                                placeholder="Contoh: stok baru masuk, barang rusak, barang hilang, selesai laundry"></textarea>
                                        <small class="text-muted">
                                            Catatan ini akan masuk ke histori stok.
                                        </small>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-save me-1"></i>Simpan Stok
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if(isset($latestMovements) && $latestMovements->isNotEmpty())
        <div class="card mt-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h4 class="card-title mb-1">Histori Stok Terbaru</h4>
                        <p class="text-muted mb-0">
                            Perubahan stok terakhir dari update manual dan pengembalian barang.
                        </p>
                    </div>

                    <a href="{{ route('item-variants.stockHistory') }}" class="btn btn-sm btn-outline-primary">
                        Lihat Semua
                    </a>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Item</th>
                                <th>Tipe</th>
                                <th>Qty</th>
                                <th>Stok Total</th>
                                <th>Stok Siap Sewa</th>
                                <th>Admin</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($latestMovements as $movement)
                                <tr>
                                    <td>{{ $movement->created_at->format('d-m-Y H:i') }}</td>
                                    <td>
                                        <div class="fw-semibold">
                                            {{ $movement->itemVariant->item->name ?? '-' }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $movement->itemVariant->size ?? '-' }}
                                            @if($movement->itemVariant?->color)
                                                / {{ $movement->itemVariant->color }}
                                            @endif
                                        </small>
                                    </td>
                                    <td>{{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}</td>
                                    <td>{{ $movement->quantity }}</td>
                                    <td>{{ $movement->stock_before }} → {{ $movement->stock_after }}</td>
                                    <td>{{ $movement->available_before }} → {{ $movement->available_after }}</td>
                                    <td>{{ $movement->user->fullname ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</section>
</div>
@endsection
