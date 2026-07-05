<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengembalian</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h2, h4 { margin: 0; }
        .muted { color: #666; }
        .summary { margin: 18px 0; width: 100%; border-collapse: collapse; }
        .summary td { border: 1px solid #ddd; padding: 8px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #ddd; padding: 7px; vertical-align: top; }
        table.data th { background: #f3f3f3; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h2>Quin Salon</h2>
    <h4>Laporan Pengembalian & Denda</h4>
    <p class="muted">
        Periode:
        {{ \Carbon\Carbon::parse($filters['date_from'])->format('d-m-Y') }}
        s/d
        {{ \Carbon\Carbon::parse($filters['date_to'])->format('d-m-Y') }}
    </p>

    <table class="summary">
        <tr>
            <td>Total Pengembalian<br><strong>{{ $summary['total_returned'] }}</strong></td>
            <td>Pengembalian Terlambat<br><strong>{{ $summary['late_returned'] }}</strong></td>
            <td>Denda Telat<br><strong>Rp{{ number_format($summary['late_fee'], 0, ',', '.') }}</strong></td>
            <td>Denda Kerusakan<br><strong>Rp{{ number_format($summary['damage_fee'], 0, ',', '.') }}</strong></td>
            <td>Total Denda<br><strong>Rp{{ number_format($summary['total_return_fee'], 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Booking</th>
                <th>Kode Order</th>
                <th>Customer</th>
                <th>Tanggal Kembali</th>
                <th>Kondisi</th>
                <th class="text-center">Telat</th>
                <th class="text-right">Denda Telat</th>
                <th class="text-right">Denda Rusak</th>
                <th class="text-right">Total Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse($returnedBookings as $index => $booking)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $booking->booking_code }}</td>
                    <td>{{ $booking->order->order_code ?? '-' }}</td>
                    <td>
                        {{ $booking->order->user->fullname ?? '-' }}<br>
                        <span class="muted">{{ $booking->order->user->phone ?? '-' }}</span>
                    </td>
                    <td>{{ $booking->returned_at ? $booking->returned_at->format('d-m-Y H:i') : '-' }}</td>
                    <td>{{ $booking->return_condition ? ucwords(str_replace('_', ' ', $booking->return_condition)) : '-' }}</td>
                    <td class="text-center">{{ $booking->late_days }} hari</td>
                    <td class="text-right">Rp{{ number_format($booking->late_fee, 0, ',', '.') }}</td>
                    <td class="text-right">Rp{{ number_format($booking->damage_fee, 0, ',', '.') }}</td>
                    <td class="text-right">Rp{{ number_format($booking->total_return_fee, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Tidak ada data pengembalian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
