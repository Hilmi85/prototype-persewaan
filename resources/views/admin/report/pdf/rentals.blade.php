<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penyewaan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h2, h4 { margin: 0; }
        .muted { color: #666; }
        .summary { margin: 18px 0; width: 100%; border-collapse: collapse; }
        .summary td { border: 1px solid #ddd; padding: 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.data th, table.data td { border: 1px solid #ddd; padding: 7px; vertical-align: top; }
        table.data th { background: #f3f3f3; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h2>Quin Salon</h2>
    <h4>Laporan Penyewaan</h4>
    <p class="muted">
        Periode:
        {{ \Carbon\Carbon::parse($filters['date_from'])->format('d-m-Y') }}
        s/d
        {{ \Carbon\Carbon::parse($filters['date_to'])->format('d-m-Y') }}
    </p>

    <table class="summary">
        <tr>
            <td>Total Booking<br><strong>{{ $summary['total_bookings'] }}</strong></td>
            <td>Scheduled<br><strong>{{ $summary['scheduled'] }}</strong></td>
            <td>Barang Diambil<br><strong>{{ $summary['picked_up'] }}</strong></td>
            <td>Terlambat<br><strong>{{ $summary['late'] }}</strong></td>
            <td>Dikembalikan<br><strong>{{ $summary['returned'] }}</strong></td>
        </tr>
    </table>

    <h4>Item Paling Sering Disewa</h4>
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Item</th>
                <th>Kategori</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topItems as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->category_name ?? '-' }}</td>
                    <td class="text-center">{{ $item->total_qty }}</td>
                    <td class="text-right">Rp{{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Tidak ada data item.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h4>Bundle Paling Sering Disewa</h4>
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Bundle</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topBundles as $index => $bundle)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $bundle->bundle_name }}</td>
                    <td class="text-center">{{ $bundle->total_qty }}</td>
                    <td class="text-right">Rp{{ number_format($bundle->total_revenue, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Tidak ada data bundle.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h4>Booking Terlambat</h4>
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Booking</th>
                <th>Customer</th>
                <th>Mulai Sewa</th>
                <th>Selesai Sewa</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lateBookings as $index => $booking)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $booking->booking_code }}</td>
                    <td>{{ $booking->order->user->fullname ?? '-' }}</td>
                    <td>{{ $booking->rental_start ? $booking->rental_start->format('d-m-Y') : '-' }}</td>
                    <td>{{ $booking->rental_end ? $booking->rental_end->format('d-m-Y') : '-' }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $booking->booking_status)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada booking terlambat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
