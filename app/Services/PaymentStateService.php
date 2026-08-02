<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentStateService
{
    public function sync(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = Payment::query()->lockForUpdate()->find($payment->id);
            if (! $lockedPayment) {
                return;
            }

            $order = Order::with([
                'rentalBookings',
                'serviceAppointments',
            ])
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->first();
            if (! $order) {
                return;
            }

            $newStatus = match ($lockedPayment->payment_status) {
                'paid' => $this->paidOrderStatus($order->status),
                'expired' => 'expired',
                'failed', 'refunded' => 'cancelled',
                default => $order->status,
            };

            if ($order->status !== $newStatus) {
                $order->update(['status' => $newStatus]);
            }

            foreach ($order->rentalBookings as $booking) {
                if ($lockedPayment->payment_status === 'paid'
                    && in_array($booking->booking_status, [
                        'pending', 'rescheduled', 'cancelled',
                    ], true)) {
                    $booking->update(['booking_status' => 'scheduled']);
                }

                if (in_array($lockedPayment->payment_status, [
                    'failed', 'expired', 'refunded',
                ], true) && ! in_array($booking->booking_status, [
                    'cancelled', 'returned',
                ], true)) {
                    $booking->update(['booking_status' => 'cancelled']);
                }
            }

            foreach ($order->serviceAppointments as $appointment) {
                if ($lockedPayment->payment_status === 'paid'
                    && in_array($appointment->appointment_status, [
                        'pending',
                        'cancelled',
                    ], true)) {
                    $appointment->update([
                        'appointment_status' => 'confirmed',
                    ]);
                }

                if (in_array($lockedPayment->payment_status, [
                    'failed',
                    'expired',
                    'refunded',
                ], true) && $appointment->appointment_status !== 'completed') {
                    $appointment->update([
                        'appointment_status' => 'cancelled',
                    ]);
                }
            }
        });
    }

    private function paidOrderStatus(string $currentStatus): string
    {
        return in_array($currentStatus, [
            'booked', 'in_progress', 'completed', 'success',
        ], true) ? $currentStatus : 'confirmed';
    }
}
