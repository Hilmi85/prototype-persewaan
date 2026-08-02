<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ExpiredOrderService;
use App\Support\AdminTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request, ExpiredOrderService $expiredOrderService)
    {
        $filters = $request->only([
            'search',
            'order_status',
            'payment_status',
            'payment_method',
            'date_from',
            'date_to',
            'per_page',
        ]);

        $orders = Order::query()
            ->with([
                'user',
                'orderItems.item',
                'orderBundles.bundle',
                'payments',
                'rentalBookings',
                'serviceAppointments.item',
            ])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $search = trim($search);

                $query->where(function ($q) use ($search) {
                    $q->where('order_code', 'like', "%{$search}%")
                        ->orWhere('jenis_acara', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('fullname', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['order_status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($filters['payment_status'] ?? null, function ($query, $status) {
                $query->whereHas('payments', function ($paymentQuery) use ($status) {
                    $paymentQuery->where('payment_status', $status);
                });
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereHas('payments', function ($paymentQuery) use ($method) {
                    $paymentQuery->where('method', $method);
                });
            })
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('created_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('created_at', '<=', $date);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        $expiredPendingCount = $expiredOrderService->countExpiredPendingQrisOrders();

        return view('admin.order.index', compact('orders', 'expiredPendingCount', 'filters'));
    }

    public function show(Order $order)
    {
        $order->load([
            'user',
            'orderItems.item',
            'orderItems.orderItemVariants.itemVariant',
            'orderBundles.bundle',
            'recommendedBundle',
            'recommendationHistory',
            'payments',
            'rentalBookings.returnedBy',
            'serviceAppointments.item',
        ]);

        return view('admin.order.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,booked,in_progress,completed,cancelled,expired',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order = Order::with([
                'rentalBookings',
                'serviceAppointments',
            ])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order->update([
                'status' => $validated['status'],
            ]);

            $this->syncBookingsFromOrderStatus($order, $validated['status']);
            $this->syncAppointmentsFromOrderStatus(
                $order,
                $validated['status']
            );
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Status order berhasil diperbarui dan status booking terkait sudah diselaraskan.');
    }

    public function expirePendingOrders(ExpiredOrderService $expiredOrderService)
    {
        $result = $expiredOrderService->expirePendingQrisOrders();

        return redirect()
            ->route('orders.index')
            ->with('success', $result['expired_count'].' order QRIS pending berhasil di-expire otomatis.');
    }

    public function expireSingle(Order $order, ExpiredOrderService $expiredOrderService)
    {
        $result = $expiredOrderService->expireOrder($order);

        if (! $result) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Order ini belum bisa di-expire. Pastikan order masih pending, pembayaran QRIS masih pending, dan expired_at sudah lewat.');
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Order '.$result['order_code'].' berhasil di-expire dan booking terkait sudah dibatalkan.');
    }

    private function syncBookingsFromOrderStatus(Order $order, string $orderStatus): void
    {
        $bookingStatus = match ($orderStatus) {
            'pending' => 'pending',
            'confirmed', 'booked' => 'scheduled',
            'in_progress' => 'picked_up',
            'completed' => 'done',
            'cancelled' => 'cancelled',
            'expired' => 'cancelled',
            default => null,
        };

        if (! $bookingStatus) {
            return;
        }

        foreach ($order->rentalBookings as $booking) {
            if (in_array($booking->booking_status, ['returned', 'cancelled'], true) && $orderStatus !== 'cancelled') {
                continue;
            }

            if ($booking->returned_at && $orderStatus !== 'cancelled') {
                continue;
            }

            $booking->update([
                'booking_status' => $bookingStatus,
            ]);
        }
    }

    private function syncAppointmentsFromOrderStatus(
        Order $order,
        string $orderStatus
    ): void {
        $appointmentStatus = match ($orderStatus) {
            'pending' => 'pending',
            'confirmed', 'booked' => 'confirmed',
            'in_progress' => 'in_progress',
            'completed' => 'completed',
            'cancelled', 'expired' => 'cancelled',
            default => null,
        };

        if (! $appointmentStatus) {
            return;
        }

        foreach ($order->serviceAppointments as $appointment) {
            if ($appointment->appointment_status === 'completed'
                && $appointmentStatus !== 'cancelled') {
                continue;
            }

            $appointment->update([
                'appointment_status' => $appointmentStatus,
            ]);
        }
    }
}
