<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MidtransNotificationService
{
    public function __construct(
        private readonly PaymentStateService $paymentStateService
    ) {}

    public function process(array $payload): array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw ValidationException::withMessages([
                'configuration' => 'MIDTRANS_SERVER_KEY belum dikonfigurasi.',
            ]);
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $field) {
            if (! isset($payload[$field]) || $payload[$field] === '') {
                throw ValidationException::withMessages([
                    $field => 'Payload Midtrans tidak lengkap.',
                ]);
            }
        }

        $expectedSignature = hash(
            'sha512',
            $payload['order_id']
                .$payload['status_code']
                .$payload['gross_amount']
                .$serverKey
        );
        if (! hash_equals($expectedSignature, (string) $payload['signature_key'])) {
            throw ValidationException::withMessages([
                'signature_key' => 'Signature Midtrans tidak valid.',
            ]);
        }

        $eventKey = hash('sha256', implode('|', [
            $payload['order_id'],
            $payload['transaction_id'] ?? '-',
            $payload['transaction_status'],
            $payload['fraud_status'] ?? '-',
            $payload['status_code'],
        ]));

        $result = DB::transaction(function () use ($payload, $eventKey): array {
            $storedPayload = Arr::except($payload, ['signature_key']);
            $order = Order::where('order_code', $payload['order_id'])
                ->lockForUpdate()
                ->first();
            if (! $order) {
                throw ValidationException::withMessages([
                    'order_id' => 'Order tidak ditemukan.',
                ]);
            }

            if ($this->minorAmount($payload['gross_amount'])
                !== $this->minorAmount($order->grand_total)) {
                throw ValidationException::withMessages([
                    'gross_amount' => 'Nominal callback tidak sama dengan total order.',
                ]);
            }

            $payment = Payment::where('order_id', $order->id)
                ->where('method', 'qris')
                ->lockForUpdate()
                ->first();
            if (! $payment) {
                throw ValidationException::withMessages([
                    'payment' => 'Payment QRIS untuk order tidak ditemukan.',
                ]);
            }

            if (PaymentEvent::where('event_key', $eventKey)->exists()) {
                return ['payment' => $payment, 'duplicate' => true];
            }

            $mappedStatus = $this->mapStatus(
                $payload['transaction_status'],
                $payload['fraud_status'] ?? null
            );

            // Status lunas hanya boleh mundur jika gateway mengirim refund.
            if ($payment->payment_status === 'paid'
                && ! in_array($mappedStatus, ['paid', 'refunded'], true)) {
                $mappedStatus = 'paid';
            }

            $payment->update([
                'gateway_ref' => 'midtrans_snap',
                'transaction_ref' => $payload['transaction_id'] ?? $payment->transaction_ref,
                // Nominal selalu snapshot order; tidak pernah diambil dari callback.
                'amount' => $order->grand_total,
                'payment_status' => $mappedStatus,
                'paid_at' => $mappedStatus === 'paid'
                    ? ($payment->paid_at ?: now())
                    : $payment->paid_at,
                'expired_at' => $mappedStatus === 'expired'
                    ? ($payment->expired_at ?: now())
                    : $payment->expired_at,
                'midtrans_status' => $payload['transaction_status'],
                'fraud_status' => $payload['fraud_status'] ?? null,
                'payment_type' => $payload['payment_type'] ?? $payment->payment_type,
                'notification_payload' => $storedPayload,
                'last_notification_hash' => hash(
                    'sha256',
                    json_encode($storedPayload, JSON_UNESCAPED_SLASHES)
                ),
            ]);

            PaymentEvent::create([
                'payment_id' => $payment->id,
                'event_key' => $eventKey,
                'gateway' => 'midtrans',
                'gateway_status' => $payload['transaction_status'],
                'mapped_status' => $mappedStatus,
                'payload' => $storedPayload,
                'processed_at' => now(),
            ]);

            return ['payment' => $payment->fresh(), 'duplicate' => false];
        }, 3);

        if (! $result['duplicate']) {
            $this->paymentStateService->sync($result['payment']);
        }

        return [
            'duplicate' => $result['duplicate'],
            'payment_status' => $result['payment']->payment_status,
        ];
    }

    private function mapStatus(string $status, ?string $fraudStatus): string
    {
        return match ($status) {
            'settlement' => 'paid',
            'capture' => $fraudStatus === 'challenge' ? 'pending' : 'paid',
            'pending' => 'pending',
            'deny', 'cancel', 'failure' => 'failed',
            'expire' => 'expired',
            'refund', 'partial_refund' => 'refunded',
            default => 'pending',
        };
    }

    private function minorAmount(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
