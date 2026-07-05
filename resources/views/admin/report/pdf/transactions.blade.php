<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi</title>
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
    <h4>Laporan Transaksi</h4>
    <p class="muted">
        Periode:
        {{ \Carbon\Carbon::parse($filters['date_from'])->format('d-m-Y') }}
        s/d
        {{ \Carbon\Carbon::parse($filters['date_to'])->format('d-m-Y') }}
    </p>

    <table class="summary">
        <tr>
            <td>Total Order<br><strong>{{ $summary['total_orders'] }}</strong></td>
            <td>Order Selesai<br><strong>{{ $summary['completed_orders'] }}</strong></td>
            <td>Order Batal<br><strong>{{ $summary['cancelled_orders'] }}</strong></td>
            <td>Pendapatan Paid<br><strong>Rp{{ number_format($summary['paid_revenue'], 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Order</th>
                <th>Customer</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Pembayaran</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $index => $order)
                @php
                    $payment = $order->payments->first();
                @endphp

                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $order->order_code }}</td>
                    <td>
                        {{ $order->user->fullname ?? '-' }}<br>
                        <span class="muted">{{ $order->user->phone ?? '-' }}</span>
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
                    <td class="text-right">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data transaksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
