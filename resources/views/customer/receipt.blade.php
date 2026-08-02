<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi {{ $order->order_code }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #1d5048;
            --primary-dark: #123a35;
            --ink: #172522;
            --muted: #687773;
            --surface: #ffffff;
            --soft: #f1f5f2;
            --line: #dfe8e3;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 20px;
            background: #f4f7f5;
            color: var(--ink);
            font-family: "Manrope", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
        }

        .receipt-wrapper {
            max-width: 820px;
            margin: 0 auto;
            padding: clamp(24px, 5vw, 48px);
            border: 1px solid var(--line);
            border-radius: 22px;
            background: var(--surface);
            box-shadow: 0 24px 70px rgba(20, 48, 42, 0.09);
        }

        .header {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 32px;
            padding-bottom: 28px;
            border-bottom: 1px solid var(--line);
        }

        .brand h1 {
            margin: 0;
            color: var(--primary);
            font-size: 26px;
            letter-spacing: -0.04em;
        }

        .brand p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 13px;
        }

        .status {
            text-align: right;
        }

        .status-badge {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.07em;
        }

        .status-paid {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-pending {
            background: #fff3cd;
            color: #664d03;
        }

        .status-failed {
            background: #f8d7da;
            color: #842029;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h3 {
            margin: 0 0 14px;
            padding-bottom: 9px;
            border-bottom: 1px solid var(--line);
            color: var(--ink);
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table.info td {
            padding: 6px 0;
            vertical-align: top;
        }

        table.info td:first-child {
            width: 190px;
            color: var(--muted);
        }

        table.items th,
        table.items td {
            padding: 11px 12px;
            border: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
        }

        table.items th {
            background: var(--soft);
            color: #4e625c;
            font-size: 11px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .text-right {
            text-align: right;
        }

        .summary {
            margin-left: auto;
            width: 320px;
            max-width: 100%;
        }

        .summary td {
            padding: 8px 0;
        }

        .summary tr.total td {
            border-top: 2px solid var(--primary);
            font-size: 18px;
            font-weight: 800;
            color: var(--primary);
        }

        .actions {
            max-width: 820px;
            margin: 18px auto 0;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border: 1px solid transparent;
            border-radius: 999px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            font-weight: 800;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-secondary {
            border-color: var(--line);
            background: #fff;
            color: var(--primary);
        }

        .footer {
            margin-top: 32px;
            padding-top: 20px;
            border-top: 1px dashed var(--line);
            color: var(--muted);
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 640px) {
            body {
                padding: 12px;
            }

            .receipt-wrapper {
                padding: 22px 17px;
                border-radius: 16px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .status {
                text-align: left;
            }

            .section {
                overflow-x: auto;
            }

            table.info td:first-child {
                width: 130px;
            }

            table.items {
                min-width: 650px;
            }
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .receipt-wrapper {
                border: none;
                max-width: 100%;
                padding: 0;
                box-shadow: none;
            }

            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
@php
    $whatsappService = app(\App\Services\WhatsappMessageService::class);
    $adminWhatsappUrl = $whatsappService->customerAskAdminFromOrder($order);

    $paymentStatus = $payment->payment_status ?? 'pending';

    $statusLabel = match($paymentStatus) {
        'paid' => 'LUNAS',
        'failed' => 'GAGAL',
        'expired' => 'KEDALUWARSA',
        'refunded' => 'REFUND',
        default => 'PENDING',
    };

    $statusClass = $paymentStatus === 'paid'
        ? 'status-paid'
        : ($paymentStatus === 'pending' ? 'status-pending' : 'status-failed');

    $termsSnapshot = app(\App\Services\RentalTermsService::class)->normalizeSnapshot($order->terms_snapshot);
    $acceptedTerms = $termsSnapshot['rules'] ?? [];
@endphp

<div class="receipt-wrapper">
    <div class="header">
        <div class="brand">
            <h1>Quin Salon</h1>
            <p>Struk / Bukti Transaksi Customer</p>
        </div>

        <div class="status">
            <div class="status-badge {{ $statusClass }}">
                {{ $statusLabel }}
            </div>
            <p style="margin-bottom: 0;">
                {{ now()->format('d-m-Y H:i') }}
            </p>
        </div>
    </div>

    <div class="section">
        <h3>Data Transaksi</h3>

        <table class="info">
            <tr>
                <td>Kode Order</td>
                <td><strong>{{ $order->order_code }}</strong></td>
            </tr>
            <tr>
                <td>Kode Payment</td>
                <td>{{ $payment->payment_code ?? '-' }}</td>
            </tr>
            <tr>
                <td>Metode Pembayaran</td>
                <td>{{ strtoupper($payment->method ?? $order->payment_method ?? '-') }}</td>
            </tr>
            <tr>
                <td>Status Order</td>
                <td>{{ strtoupper(str_replace('_', ' ', $order->status)) }}</td>
            </tr>
            <tr>
                <td>Tanggal Order</td>
                <td>{{ $order->created_at->format('d-m-Y H:i') }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3>Data Customer</h3>

        <table class="info">
            <tr>
                <td>Nama</td>
                <td>{{ $order->user->fullname ?? '-' }}</td>
            </tr>
            <tr>
                <td>No. WhatsApp</td>
                <td>{{ $order->user->phone ?? '-' }}</td>
            </tr>
            <tr>
                <td>Email</td>
                <td>{{ $order->user->email ?? '-' }}</td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>{{ $order->user->address ?? '-' }}</td>
            </tr>
        </table>
    </div>

    @if($booking)
        <div class="section">
            <h3>Data Booking</h3>

            <table class="info">
                <tr>
                    <td>Kode Booking</td>
                    <td>{{ $booking->booking_code }}</td>
                </tr>
                <tr>
                    <td>Jenis Acara</td>
                    <td>{{ $booking->event_type ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Tanggal Acara</td>
                    <td>{{ optional($booking->event_date)->format('d-m-Y') ?? '-' }}</td>
                </tr>
                @if($booking->rental_start || $booking->rental_end)
                    <tr>
                        <td>Mulai Sewa Barang</td>
                        <td>{{ optional($booking->rental_start)->format('d-m-Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Selesai Sewa Barang</td>
                        <td>{{ optional($booking->rental_end)->format('d-m-Y') ?? '-' }}</td>
                    </tr>
                @endif
                @if($order->serviceAppointments->isEmpty() && $booking->makeup_date)
                    <tr>
                        <td>Tanggal Rias (Data Lama)</td>
                        <td>{{ optional($booking->makeup_date)->format('d-m-Y') }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Status Booking</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $booking->booking_status)) }}</td>
                </tr>
            </table>
        </div>
    @endif

    @if($order->serviceAppointments->isNotEmpty())
        <div class="section">
            <h3>Jadwal Jasa Rias</h3>

            @foreach($order->serviceAppointments as $appointment)
                <table class="info">
                    <tr>
                        <td>Layanan</td>
                        <td>{{ $appointment->item->name ?? 'Jasa Rias' }}</td>
                    </tr>
                    <tr>
                        <td>Kode Jadwal</td>
                        <td>{{ $appointment->appointment_code }}</td>
                    </tr>
                    <tr>
                        <td>Waktu</td>
                        <td>
                            {{ optional($appointment->starts_at)->format('d-m-Y H:i') ?? '-' }}
                            - {{ optional($appointment->ends_at)->format('H:i') ?? '-' }} WIB
                        </td>
                    </tr>
                    <tr>
                        <td>Jumlah Orang</td>
                        <td>{{ $appointment->people_count }}</td>
                    </tr>
                    <tr>
                        <td>Lokasi</td>
                        <td>
                            {{ \App\Support\MakeupServiceOptions::locationLabel($appointment->location_type) }}
                            @if($appointment->location_address)
                                <br>{{ $appointment->location_address }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Status</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $appointment->appointment_status)) }}</td>
                    </tr>
                </table>
            @endforeach
        </div>
    @endif

    <div class="section">
        <h3>Detail Pesanan</h3>

        <table class="items">
            <thead>
                <tr>
                    <th>Item / Paket</th>
                    <th>Varian</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>
                @foreach($order->orderBundles as $orderBundle)
                    <tr>
                        <td>
                            <strong>{{ $orderBundle->bundle->bundle_name ?? '-' }}</strong>
                            @if($orderBundle->bundle && $orderBundle->bundle->bundleItems->count())
                                <br>
                                <small>
                                    {{ $orderBundle->bundle->bundleItems->map(fn ($bundleItem) => $bundleItem->item->name ?? null)->filter()->implode(', ') }}
                                </small>
                            @endif
                        </td>
                        <td>Paket</td>
                        <td>{{ $orderBundle->quantity }}</td>
                        <td>Rp{{ number_format($orderBundle->price, 0, ',', '.') }}</td>
                        <td>Rp{{ number_format($orderBundle->total_price, 0, ',', '.') }}</td>
                    </tr>
                @endforeach

                @foreach($order->orderItems as $orderItem)
                    <tr>
                        <td>{{ $orderItem->item->name ?? '-' }}</td>
                        <td>
                            @forelse($orderItem->orderItemVariants as $orderItemVariant)
                                {{ $orderItemVariant->itemVariant->size ?? '-' }}
                                @if($orderItemVariant->itemVariant?->color)
                                    / {{ $orderItemVariant->itemVariant->color }}
                                @endif
                                <br>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td>{{ $orderItem->quantity }}</td>
                        <td>
                            @if($orderItem->price > 0)
                                Rp{{ number_format($orderItem->price, 0, ',', '.') }}
                            @else
                                Termasuk Paket
                            @endif
                        </td>
                        <td>
                            @if($orderItem->total_price > 0)
                                Rp{{ number_format($orderItem->total_price, 0, ',', '.') }}
                            @else
                                Termasuk Paket
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <table class="summary">
            <tr>
                <td>Subtotal</td>
                <td class="text-right">Rp{{ number_format($order->subtotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pajak</td>
                <td class="text-right">Rp{{ number_format($order->tax, 0, ',', '.') }}</td>
            </tr>
            <tr class="total">
                <td>Total</td>
                <td class="text-right">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3>Persetujuan Aturan Sewa</h3>

        <table class="info">
            <tr>
                <td>Waktu Persetujuan</td>
                <td>
                    <strong>
                        {{ $order->terms_accepted_at ? $order->terms_accepted_at->format('d-m-Y H:i') : $order->created_at->format('d-m-Y H:i') }}
                    </strong>
                </td>
            </tr>
        </table>

        <ol style="margin-top: 12px; padding-left: 20px;">
            @foreach($acceptedTerms as $term)
                <li style="margin-bottom: 8px;">
                    <strong>{{ $term['title'] }}</strong><br>
                    <span>{{ $term['description'] }}</span>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="footer">
        Struk ini dibuat otomatis oleh sistem Quin Salon.
        Simpan struk ini sebagai bukti transaksi.
    </div>
</div>

<div class="actions">
    <button onclick="window.print()" class="btn btn-primary">
        Unduh / Cetak PDF
    </button>

    @if($adminWhatsappUrl)
        <a href="{{ $adminWhatsappUrl }}" target="_blank" class="btn btn-primary">
            Chat Admin
        </a>
    @endif

    <a href="{{ route('checkout.success', $order->order_code) }}" class="btn btn-secondary">
        Kembali
    </a>
</div>

</body>
</html>
