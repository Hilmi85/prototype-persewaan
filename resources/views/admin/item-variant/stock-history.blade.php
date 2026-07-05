@extends('admin.layouts.master')
@section('title', 'Histori Stok')

@section('content')
@php
    $movementLabels = [
        'initial_stock' => 'Stok Awal',
        'variant_update' => 'Edit Varian',
        'add' => 'Tambah Stok',
        'reduce' => 'Kurangi Stok',
        'set_total' => 'Atur Total',
        'set_available' => 'Atur Siap Sewa',
        'return_restore_available' => 'Pengembalian - Siap Sewa',
        'return_hold_unavailable' => 'Pengembalian - Ditahan',
        'return_reduce_total' => 'Pengembalian - Rusak/Hilang',
    ];

    $movementBadges = [
        'initial_stock' => 'primary',
        'variant_update' => 'info',
        'add' => 'success',
        'reduce' => 'danger',
        'set_total' => 'warning text-dark',
        'set_available' => 'warning text-dark',
        'return_restore_available' => 'success',
        'return_hold_unavailable' => 'secondary',
        'return_reduce_total' => 'danger',
    ];
@endphp

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Histori Stok</h3>
            <p class="text-muted mb-0">
                Riwayat perubahan stok total dan stok siap sewa setiap varian.
            </p>
        </div>

        <a href="{{ route('item-variants.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Stok
        </a>
    </div>
</div>

<div class="page-content">
<section class="section">
    <div class="card border mb-4">
        <div class="card-body">
            <form action="{{ route('item-variants.stockHistory') }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Cari</label>
                        <input type="text"
                               name="search"
                               class="form-control"
                               value="{{ request('search') }}"
                               placeholder="Item / SKU / order / booking / catatan">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tipe Perubahan</label>
                        <select name="movement_type" class="form-select">
                            <option value="">Semua</option>
                            @foreach($movementLabels as $type => $label)
                                <option value="{{ $type }}" {{ request('movement_type') === $type ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tanggal</label>
                        <div class="input-group">
                            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                        </div>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i>Filter
                        </button>

                        <a href="{{ route('item-variants.stockHistory') }}" class="btn btn-light">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="card-title mb-0">Daftar Histori Stok</h4>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Item / Varian</th>
                            <th>Tipe</th>
                            <th>Qty</th>
                            <th>Stok Total</th>
                            <th>Stok Siap Sewa</th>
                            <th>Referensi</th>
                            <th>Admin</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($movements as $index => $movement)
                            @php
                                $variant = $movement->itemVariant;
                                $item = $variant?->item;
                                $badge = $movementBadges[$movement->movement_type] ?? 'secondary';
                                $label = $movementLabels[$movement->movement_type] ?? ucwords(str_replace('_', ' ', $movement->movement_type));
                            @endphp

                            <tr>
                                <td>{{ $movements->firstItem() + $index }}</td>

                                <td>
                                    {{ $movement->created_at->format('d-m-Y H:i') }}
                                </td>

                                <td>
                                    <div class="fw-semibold">{{ $item->name ?? '-' }}</div>
                                    <small class="text-muted">
                                        {{ $variant->size ?? '-' }}
                                        @if($variant?->color)
                                            / {{ $variant->color }}
                                        @endif
                                        <br>
                                        SKU: {{ $variant->sku_code ?? '-' }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-{{ $badge }}">
                                        {{ $label }}
                                    </span>
                                </td>

                                <td>{{ $movement->quantity }}</td>

                                <td>
                                    {{ $movement->stock_before }}
                                    <i class="bi bi-arrow-right mx-1"></i>
                                    <strong>{{ $movement->stock_after }}</strong>
                                </td>

                                <td>
                                    {{ $movement->available_before }}
                                    <i class="bi bi-arrow-right mx-1"></i>
                                    <strong>{{ $movement->available_after }}</strong>
                                </td>

                                <td>
                                    @if($movement->order)
                                        <div>Order: {{ $movement->order->order_code }}</div>
                                    @endif

                                    @if($movement->rentalBooking)
                                        <div>Booking: {{ $movement->rentalBooking->booking_code }}</div>
                                    @endif

                                    @if(!$movement->order && !$movement->rentalBooking)
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ $movement->user->fullname ?? '-' }}
                                </td>

                                <td style="min-width: 180px;">
                                    {{ $movement->notes ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    Belum ada histori stok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($movements->hasPages())
                <div class="mt-3">
                    {{ $movements->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
</div>
@endsection
