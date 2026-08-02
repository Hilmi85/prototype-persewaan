<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;
use Throwable;

class MidtransSnapService
{
    public function createQrisTransaction(Order $order, Payment $payment, array $itemDetails = []): Payment
    {
        $this->configure('payment-'.$payment->id);

        $grossAmount = (int) round($order->grand_total);

        if ($grossAmount <= 0) {
            throw new PaymentGatewayException(
                'Pembayaran QRIS membutuhkan total order lebih dari Rp0.'
            );
        }

        $params = [
            'enabled_payments' => $this->qrisChannels(),
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $grossAmount,
            ],

            'customer_details' => [
                'first_name' => $order->user->fullname ?? 'Customer',
                'email' => $order->user->email,
                'phone' => $order->user->phone,
                'billing_address' => [
                    'first_name' => $order->user->fullname ?? 'Customer',
                    'phone' => $order->user->phone,
                    'address' => $order->user->address,
                ],
            ],

            'item_details' => $this->normalizeItemDetails($itemDetails, $order),

            'callbacks' => [
                'finish' => route('checkout.success', $order->order_code),
                'unfinish' => route('checkout.success', $order->order_code),
                'error' => route('checkout.success', $order->order_code),
            ],

            'expiry' => [
                'start_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'hour',
                'duration' => 24,
            ],
        ];

        try {
            $snap = Snap::createTransaction($params);
        } catch (Throwable $exception) {
            Log::warning('Pembuatan transaksi QRIS Midtrans gagal.', [
                'order_code' => $order->order_code,
                'environment' => config('midtrans.is_production')
                    ? 'production'
                    : 'sandbox',
                'channels' => $params['enabled_payments'],
                'exception' => $exception::class,
                'gateway_message' => Str::limit($exception->getMessage(), 300),
            ]);

            throw new PaymentGatewayException(
                $this->friendlyGatewayError($exception),
                previous: $exception
            );
        }

        if (blank($snap->token ?? null) || blank($snap->redirect_url ?? null)) {
            throw new PaymentGatewayException(
                'Midtrans tidak mengembalikan sesi pembayaran yang lengkap. Silakan coba kembali.'
            );
        }

        $payment->update([
            'gateway_ref' => 'midtrans_snap',
            'transaction_ref' => $order->order_code,
            'snap_token' => $snap->token ?? null,
            'redirect_url' => $snap->redirect_url ?? null,
            'response_payload' => json_decode(json_encode($snap), true),
            'expired_at' => now()->addDay(),
        ]);

        return $payment->fresh();
    }

    /**
     * Status diambil langsung dari API Midtrans menggunakan server key.
     * Respons tetap diproses oleh MidtransNotificationService agar signature,
     * nominal, idempotensi, dan transisi status memakai validasi yang sama.
     */
    public function transactionStatus(string $orderCode): array
    {
        $this->configure();

        return json_decode(
            json_encode(Transaction::status($orderCode), JSON_THROW_ON_ERROR),
            true,
            flags: JSON_THROW_ON_ERROR
        );
    }

    public function snapJsUrl(): string
    {
        return config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function configure(?string $idempotencyKey = null): void
    {
        if (blank(config('midtrans.server_key'))) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di file .env.');
        }

        if (blank(config('midtrans.client_key'))) {
            throw new RuntimeException('MIDTRANS_CLIENT_KEY belum diisi di file .env.');
        }

        MidtransConfig::$serverKey = config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production');
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
        $this->clearDynamicRequestHeaders();
        MidtransConfig::$appendNotifUrl = null;
        MidtransConfig::$overrideNotifUrl = $this->notificationUrl();
        MidtransConfig::$paymentIdempotencyKey = $idempotencyKey;
    }

    /**
     * SDK Midtrans menyimpan opsi cURL secara static. Bersihkan header dinamis
     * dari request sebelumnya agar worker PHP yang hidup lama tidak mengirim
     * idempotency key atau notification URL milik transaksi lain.
     */
    private function clearDynamicRequestHeaders(): void
    {
        if (! defined('CURLOPT_HTTPHEADER')
            || ! isset(MidtransConfig::$curlOptions[CURLOPT_HTTPHEADER])) {
            return;
        }

        MidtransConfig::$curlOptions[CURLOPT_HTTPHEADER] = array_values(
            array_filter(
                MidtransConfig::$curlOptions[CURLOPT_HTTPHEADER],
                fn ($header) => ! preg_match(
                    '/^(X-Append-Notification|X-Override-Notification|Idempotency-Key):/i',
                    (string) $header
                )
            )
        );

        if (MidtransConfig::$curlOptions[CURLOPT_HTTPHEADER] === []) {
            unset(MidtransConfig::$curlOptions[CURLOPT_HTTPHEADER]);
        }
    }

    private function qrisChannels(): array
    {
        $channels = collect(config('midtrans.qris_channels', []))
            ->map(fn ($channel) => strtolower(trim((string) $channel)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        /*
         * Checkout ini secara eksplisit dijual sebagai QRIS, bukan GoPay atau
         * ShopeePay. Midtrans menyediakan channel generic QRIS dengan kode
         * `other_qris`; mengirim beberapa e-wallet sekaligus membuat Snap
         * menampilkan alur berbeda dan pengguna mudah memasukkan QR/link yang
         * salah ke QRIS Simulator.
         */
        if (! in_array('other_qris', $channels, true)) {
            throw new PaymentGatewayException(
                'Channel QRIS Midtrans belum dikonfigurasi. Isi MIDTRANS_QRIS_CHANNELS=other_qris.'
            );
        }

        return ['other_qris'];
    }

    private function notificationUrl(): ?string
    {
        $url = trim((string) config('midtrans.notification_url'));

        if ($url === '') {
            return null;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)
            || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new PaymentGatewayException(
                'MIDTRANS_NOTIFICATION_URL harus berupa URL HTTPS publik.'
            );
        }

        return $url;
    }

    private function friendlyGatewayError(Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'no payment channel')
            || str_contains($message, 'payment type')
            || str_contains($message, 'other_qris')) {
            return 'Channel Other QRIS belum aktif pada akun Midtrans Sandbox. Aktifkan Other QRIS/GoPay pada Snap Preferences lalu coba kembali.';
        }

        if (str_contains($message, '401')
            || str_contains($message, 'access denied')
            || str_contains($message, 'unauthorized')) {
            return 'Credential Midtrans tidak cocok dengan environment yang digunakan.';
        }

        if (str_contains($message, 'curl')
            || str_contains($message, 'resolve host')
            || str_contains($message, 'timed out')) {
            return 'Server tidak dapat terhubung ke Midtrans. Periksa koneksi internet lalu coba kembali.';
        }

        return 'Sesi QRIS Midtrans gagal dibuat. Silakan coba kembali atau pilih pembayaran tunai.';
    }

    private function normalizeItemDetails(array $itemDetails, Order $order): array
    {
        if (! empty($itemDetails)) {
            return collect($itemDetails)
                ->map(function (array $item) {
                    return [
                        'id' => (string) ($item['id'] ?? Str::random(8)),
                        'price' => (int) round($item['price'] ?? 0),
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'name' => Str::limit((string) ($item['name'] ?? 'Item'), 45, ''),
                    ];
                })
                ->values()
                ->all();
        }

        return [[
            'id' => 'ORDER-'.$order->id,
            'price' => (int) round($order->grand_total),
            'quantity' => 1,
            'name' => Str::limit('Pembayaran '.$order->order_code, 45, ''),
        ]];
    }
}
