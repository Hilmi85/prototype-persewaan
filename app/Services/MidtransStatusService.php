<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Validation\ValidationException;

class MidtransStatusService
{
    public function __construct(
        private readonly MidtransSnapService $snapService,
        private readonly MidtransNotificationService $notificationService
    ) {}

    public function synchronize(Payment $payment): Payment
    {
        if ($payment->method !== 'qris' || $payment->payment_status === 'paid') {
            return $payment;
        }

        $payment->loadMissing('order');
        if (! $payment->order) {
            throw ValidationException::withMessages([
                'order' => 'Order payment Midtrans tidak ditemukan.',
            ]);
        }

        $payload = $this->snapService->transactionStatus(
            $payment->order->order_code
        );

        $this->notificationService->process($payload);

        return $payment->fresh();
    }
}
