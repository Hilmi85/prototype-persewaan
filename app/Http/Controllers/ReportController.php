<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderBundle;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RentalBooking;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->reportFilters($request);

        $transactionSummary = $this->transactionSummary($filters);
        $rentalSummary = $this->rentalSummary($filters);
        $returnSummary = $this->returnSummary($filters);

        $transactions = $this->transactionQuery($filters)
            ->latest('orders.created_at')
            ->limit(10)
            ->get();

        $topItems = $this->topItemsQuery($filters)->limit(10)->get();
        $topBundles = $this->topBundlesQuery($filters)->limit(10)->get();

        $lateBookings = $this->lateBookingQuery($filters)
            ->latest('rental_bookings.rental_end')
            ->limit(10)
            ->get();

        $returnedBookings = $this->returnedBookingQuery($filters)
            ->latest('rental_bookings.returned_at')
            ->limit(10)
            ->get();

        return view('admin.report.index', compact(
            'filters',
            'transactionSummary',
            'rentalSummary',
            'returnSummary',
            'transactions',
            'topItems',
            'topBundles',
            'lateBookings',
            'returnedBookings'
        ));
    }

    public function transactionsPdf(Request $request)
    {
        $filters = $this->reportFilters($request);

        $summary = $this->transactionSummary($filters);

        $transactions = $this->transactionQuery($filters)
            ->latest('orders.created_at')
            ->get();

        $pdf = Pdf::loadView('admin.report.pdf.transactions', compact(
            'filters',
            'summary',
            'transactions'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('laporan-transaksi-' . now()->format('Ymd-His') . '.pdf');
    }

    public function rentalsPdf(Request $request)
    {
        $filters = $this->reportFilters($request);

        $summary = $this->rentalSummary($filters);
        $topItems = $this->topItemsQuery($filters)->get();
        $topBundles = $this->topBundlesQuery($filters)->get();

        $lateBookings = $this->lateBookingQuery($filters)
            ->latest('rental_bookings.rental_end')
            ->get();

        $pdf = Pdf::loadView('admin.report.pdf.rentals', compact(
            'filters',
            'summary',
            'topItems',
            'topBundles',
            'lateBookings'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penyewaan-' . now()->format('Ymd-His') . '.pdf');
    }

    public function returnsPdf(Request $request)
    {
        $filters = $this->reportFilters($request);

        $summary = $this->returnSummary($filters);

        $returnedBookings = $this->returnedBookingQuery($filters)
            ->latest('rental_bookings.returned_at')
            ->get();

        $pdf = Pdf::loadView('admin.report.pdf.returns', compact(
            'filters',
            'summary',
            'returnedBookings'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('laporan-pengembalian-' . now()->format('Ymd-His') . '.pdf');
    }

    private function reportFilters(Request $request): array
    {
        $dateFrom = $request->input('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->input('date_to') ?: now()->toDateString();

        if (Carbon::parse($dateFrom)->gt(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => $request->input('status'),
            'payment_method' => $request->input('payment_method'),
        ];
    }

    private function transactionQuery(array $filters)
    {
        return Order::query()
            ->with(['user', 'payments', 'rentalBookings'])
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '<=', $date);
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('orders.status', $status);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereHas('payments', function ($paymentQuery) use ($method) {
                    $paymentQuery->where('method', $method);
                });
            });
    }

    private function transactionSummary(array $filters): array
    {
        $orders = $this->transactionQuery($filters)->get();

        $paidPayments = Payment::query()
            ->where('payment_status', 'paid')
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('paid_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('paid_at', '<=', $date);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->where('method', $method);
            })
            ->get();

        return [
            'total_orders' => $orders->count(),
            'pending_orders' => $orders->where('status', 'pending')->count(),
            'completed_orders' => $orders->whereIn('status', ['completed', 'success'])->count(),
            'cancelled_orders' => $orders->where('status', 'cancelled')->count(),
            'gross_order_total' => $orders->sum('grand_total'),
            'paid_revenue' => $paidPayments->sum('amount'),
            'paid_count' => $paidPayments->count(),
        ];
    }

    private function rentalSummary(array $filters): array
    {
        $bookings = $this->bookingBaseQuery($filters)->get();

        return [
            'total_bookings' => $bookings->count(),
            'scheduled' => $bookings->where('booking_status', 'scheduled')->count(),
            'picked_up' => $bookings->where('booking_status', 'picked_up')->count(),
            'returned' => $bookings->where('booking_status', 'returned')->count(),
            'late' => $bookings->filter(function ($booking) {
                return !$booking->returned_at
                    && $booking->rental_end
                    && $booking->rental_end->lt(now()->startOfDay())
                    && !in_array($booking->booking_status, ['returned', 'cancelled'], true);
            })->count(),
        ];
    }

    private function returnSummary(array $filters): array
    {
        $returned = $this->returnedBookingQuery($filters)->get();

        return [
            'total_returned' => $returned->count(),
            'late_returned' => $returned->where('late_days', '>', 0)->count(),
            'late_fee' => $returned->sum('late_fee'),
            'damage_fee' => $returned->sum('damage_fee'),
            'total_return_fee' => $returned->sum('total_return_fee'),
        ];
    }

    private function bookingBaseQuery(array $filters)
    {
        return RentalBooking::query()
            ->with(['order.user', 'order.payments'])
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('rental_bookings.rental_start', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('rental_bookings.rental_end', '<=', $date);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereHas('order.payments', function ($paymentQuery) use ($method) {
                    $paymentQuery->where('method', $method);
                });
            });
    }

    private function returnedBookingQuery(array $filters)
    {
        return RentalBooking::query()
            ->with(['order.user', 'returnedBy'])
            ->whereNotNull('returned_at')
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('returned_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('returned_at', '<=', $date);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereHas('order.payments', function ($paymentQuery) use ($method) {
                    $paymentQuery->where('method', $method);
                });
            });
    }

    private function lateBookingQuery(array $filters)
    {
        return RentalBooking::query()
            ->with(['order.user'])
            ->whereNull('returned_at')
            ->whereNotIn('booking_status', ['returned', 'cancelled'])
            ->whereDate('rental_end', '<', now()->toDateString())
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('rental_start', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('rental_end', '<=', $date);
            });
    }

    private function topItemsQuery(array $filters)
    {
        return OrderItem::query()
            ->selectRaw('items.name as item_name, categories.cat_name as category_name, SUM(order_items.quantity) as total_qty, SUM(order_items.total_price) as total_revenue')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('items', 'items.id', '=', 'order_items.item_id')
            ->leftJoin('categories', 'categories.id', '=', 'items.category_id')
            ->where('orders.status', '!=', 'cancelled')
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '<=', $date);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereExists(function ($subQuery) use ($method) {
                    $subQuery->selectRaw('1')
                        ->from('payments')
                        ->whereColumn('payments.order_id', 'orders.id')
                        ->where('payments.method', $method);
                });
            })
            ->groupBy('items.name', 'categories.cat_name')
            ->orderByDesc('total_qty');
    }

    private function topBundlesQuery(array $filters)
    {
        return OrderBundle::query()
            ->selectRaw('bundles.bundle_name as bundle_name, SUM(order_bundles.quantity) as total_qty, SUM(order_bundles.total_price) as total_revenue')
            ->join('orders', 'orders.id', '=', 'order_bundles.order_id')
            ->join('bundles', 'bundles.id', '=', 'order_bundles.bundle_id')
            ->where('orders.status', '!=', 'cancelled')
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('orders.created_at', '<=', $date);
            })
            ->when($filters['payment_method'] ?? null, function ($query, $method) {
                $query->whereExists(function ($subQuery) use ($method) {
                    $subQuery->selectRaw('1')
                        ->from('payments')
                        ->whereColumn('payments.order_id', 'orders.id')
                        ->where('payments.method', $method);
                });
            })
            ->groupBy('bundles.bundle_name')
            ->orderByDesc('total_qty');
    }
}
