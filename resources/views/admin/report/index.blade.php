@extends('admin.layouts.master')

@section('title', 'Laporan Admin')

@section('content')
<div class="page-heading">
    <div class="page-title">
        <div class="row align-items-center">
            <div class="col-12 col-md-7">
                <h3>Laporan Admin</h3>
                <p class="text-subtitle text-muted mb-0">
                    Ringkasan transaksi, penyewaan, pengembalian, dan denda Quin Salon.
                </p>
            </div>

            <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
                <span class="badge bg-light text-dark border px-3 py-2">
                    Periode: {{ \Carbon\Carbon::parse($filters['date_from'])->format('d-m-Y') }}
                    s/d
                    {{ \Carbon\Carbon::parse($filters['date_to'])->format('d-m-Y') }}
                </span>
            </div>
        </div>
    </div>

    <section class="section mt-4">
        <div class="card border">
            <div class="card-body">
                <form action="{{ route('reports.index') }}" method="GET">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date"
                                   name="date_from"
                                   value="{{ $filters['date_from'] }}"
                                   class="form-control">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date"
                                   name="date_to"
                                   value="{{ $filters['date_to'] }}"
                                   class="form-control">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Status Order</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="confirmed" {{ $filters['status'] === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="booked" {{ $filters['status'] === 'booked' ? 'selected' : '' }}>Booked</option>
                                <option value="in_progress" {{ $filters['status'] === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="completed" {{ $filters['status'] === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="success" {{ $filters['status'] === 'success' ? 'selected' : '' }}>Success</option>
                                <option value="cancelled" {{ $filters['status'] === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <select name="payment_method" class="form-select">
                                <option value="">Semua Metode</option>
                                <option value="tunai" {{ $filters['payment_method'] === 'tunai' ? 'selected' : '' }}>Tunai</option>
                                <option value="qris" {{ $filters['payment_method'] === 'qris' ? 'selected' : '' }}>QRIS</option>
                            </select>
                        </div>

                        <div class="col-md-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i> Tampilkan
                            </button>

                            <a href="{{ route('reports.index') }}" class="btn btn-light">
                                Reset
                            </a>

                            <a href="{{ route('reports.transactions.pdf', request()->query()) }}"
                               class="btn btn-danger">
                                <i class="bi bi-file-earmark-pdf me-1"></i> PDF Transaksi
                            </a>

                            <a href="{{ route('reports.rentals.pdf', request()->query()) }}"
                               class="btn btn-warning">
                                <i class="bi bi-file-earmark-pdf me-1"></i> PDF Penyewaan
                            </a>

                            <a href="{{ route('reports.returns.pdf', request()->query()) }}"
                               class="btn btn-success">
                                <i class="bi bi-file-earmark-pdf me-1"></i> PDF Pengembalian
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <div class="card border shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Order</div>
                        <h4 class="mb-0">{{ $transactionSummary['total_orders'] }}</h4>
                        <small class="text-muted">Order pada periode ini</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Pendapatan Paid</div>
                        <h4 class="mb-0">Rp{{ number_format($transactionSummary['paid_revenue'], 0, ',', '.') }}</h4>
                        <small class="text-muted">{{ $transactionSummary['paid_count'] }} pembayaran lunas</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Booking</div>
                        <h4 class="mb-0">{{ $rentalSummary['total_bookings'] }}</h4>
                        <small class="text-muted">{{ $rentalSummary['late'] }} booking terlambat</small>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Denda</div>
                        <h4 class="mb-0">Rp{{ number_format($returnSummary['total_return_fee'], 0, ',', '.') }}</h4>
                        <small class="text-muted">Denda telat + kerusakan</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Ringkasan Status Order</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center g-3">
                            <div class="col-4">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Pending</div>
                                    <h5 class="mb-0">{{ $transactionSummary['pending_orders'] }}</h5>
                                </div>
                            </div>

                            <div class="col-4">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Selesai</div>
                                    <h5 class="mb-0">{{ $transactionSummary['completed_orders'] }}</h5>
                                </div>
                            </div>

                            <div class="col-4">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Batal</div>
                                    <h5 class="mb-0">{{ $transactionSummary['cancelled_orders'] }}</h5>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total nilai order</span>
                            <strong>Rp{{ number_format($transactionSummary['gross_order_total'], 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Ringkasan Booking & Pengembalian</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center g-3">
                            <div class="col-3">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Scheduled</div>
                                    <h5 class="mb-0">{{ $rentalSummary['scheduled'] }}</h5>
                                </div>
                            </div>

                            <div class="col-3">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Diambil</div>
                                    <h5 class="mb-0">{{ $rentalSummary['picked_up'] }}</h5>
                                </div>
                            </div>

                            <div class="col-3">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Kembali</div>
                                    <h5 class="mb-0">{{ $rentalSummary['returned'] }}</h5>
                                </div>
                            </div>

                            <div class="col-3">
                                <div class="p-3 rounded bg-light">
                                    <div class="text-muted small">Telat</div>
                                    <h5 class="mb-0">{{ $rentalSummary['late'] }}</h5>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total pengembalian diproses</span>
                            <strong>{{ $returnSummary['total_returned'] }}</strong>
                        </div>

                        <div class="d-flex justify-content-between mt-2">
                            <span class="text-muted">Total denda keterlambatan</span>
                            <strong>Rp{{ number_format($returnSummary['late_fee'], 0, ',', '.') }}</strong>
                        </div>

                        <div class="d-flex justify-content-between mt-2">
                            <span class="text-muted">Total denda kerusakan</span>
                            <strong>Rp{{ number_format($returnSummary['damage_fee'], 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border mt-4">
            <div class="card-header">
                <h5 class="mb-0">Preview Transaksi Terbaru</h5>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Kode Order</th>
                                <th>Customer</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $order)
                                @php
                                    $payment = $order->payments->first();
                                @endphp

                                <tr>
                                    <td class="fw-semibold">{{ $order->order_code }}</td>
                                    <td>
                                        <div>{{ $order->user->fullname ?? '-' }}</div>
                                        <small class="text-muted">{{ $order->user->phone ?? '-' }}</small>
                                    </td>
                                    <td>{{ $order->created_at->format('d-m-Y H:i') }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $order->status)) }}</td>
                                    <td>
                                        @if($payment)
                                            {{ strtoupper($payment->method) }} - {{ ucfirst($payment->payment_status) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>Rp{{ number_format($order->grand_total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada transaksi pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <small class="text-muted">
                    Preview hanya menampilkan 10 transaksi terbaru. Untuk data lengkap gunakan tombol PDF Transaksi.
                </small>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Item Paling Sering Disewa</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Kategori</th>
                                        <th>Qty</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topItems as $item)
                                        <tr>
                                            <td>{{ $item->item_name }}</td>
                                            <td>{{ $item->category_name ?? '-' }}</td>
                                            <td>{{ $item->total_qty }}</td>
                                            <td>Rp{{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Belum ada item disewa.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Bundle Paling Sering Disewa</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Bundle</th>
                                        <th>Qty</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topBundles as $bundle)
                                        <tr>
                                            <td>{{ $bundle->bundle_name }}</td>
                                            <td>{{ $bundle->total_qty }}</td>
                                            <td>Rp{{ number_format($bundle->total_revenue, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                Belum ada bundle disewa.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Booking Terlambat</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Customer</th>
                                        <th>Selesai Sewa</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($lateBookings as $booking)
                                        <tr>
                                            <td>{{ $booking->booking_code }}</td>
                                            <td>{{ $booking->order->user->fullname ?? '-' }}</td>
                                            <td>{{ $booking->rental_end ? $booking->rental_end->format('d-m-Y') : '-' }}</td>
                                            <td>{{ ucwords(str_replace('_', ' ', $booking->booking_status)) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Tidak ada booking terlambat.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Pengembalian Terbaru</h5>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Kode Booking</th>
                                        <th>Customer</th>
                                        <th>Telat</th>
                                        <th>Total Denda</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($returnedBookings as $booking)
                                        <tr>
                                            <td>{{ $booking->booking_code }}</td>
                                            <td>{{ $booking->order->user->fullname ?? '-' }}</td>
                                            <td>{{ $booking->late_days }} hari</td>
                                            <td>Rp{{ number_format($booking->total_return_fee, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Belum ada pengembalian.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </section>
</div>
@endsection
