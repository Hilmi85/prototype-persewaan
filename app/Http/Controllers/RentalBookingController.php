<?php

namespace App\Http\Controllers;

use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\RentalBooking;
use App\Models\StockMovement;
use App\Support\AdminTable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RentalBookingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only([
            'search',
            'booking_status',
            'date_from',
            'date_to',
            'per_page',
        ]);

        $baseQuery = RentalBooking::query()
            ->with([
                'order.user',
                'order.orderItems.item',
                'order.orderItems.orderItemVariants.itemVariant.item',
                'returnedBy',
            ])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $search = trim($search);

                $query->where(function ($q) use ($search) {
                    $q->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('event_type', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search) {
                            $orderQuery->where('order_code', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($userQuery) use ($search) {
                                    $userQuery->where('fullname', 'like', "%{$search}%")
                                        ->orWhere('phone', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($filters['booking_status'] ?? null, function ($query, $status) {
                if ($status === 'late') {
                    $query->whereNull('returned_at')
                        ->whereNotIn('booking_status', ['returned', 'cancelled'])
                        ->whereDate('rental_end', '<', now()->toDateString());
                } else {
                    $query->where('booking_status', $status);
                }
            })
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('rental_start', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('rental_end', '<=', $date);
            });

        $summaryRows = (clone $baseQuery)->get();

        $returnSummary = [
            'total' => $summaryRows->count(),
            'active' => $summaryRows->whereNotIn('booking_status', ['returned', 'cancelled'])->count(),
            'late' => $summaryRows->filter(function ($booking) {
                return ! $booking->returned_at
                    && $booking->rental_end
                    && $booking->rental_end->lt(now()->startOfDay())
                    && ! in_array($booking->booking_status, ['returned', 'cancelled'], true);
            })->count(),
            'returned' => $summaryRows->where('booking_status', 'returned')->count(),
        ];

        $bookings = $baseQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        return view('admin.rental-booking.index', compact('bookings', 'returnSummary', 'filters'));
    }

    public function create()
    {
        $orders = Order::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.rental-booking.create', compact('orders'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateBooking($request);

        if (empty($validated['booking_code'])) {
            $validated['booking_code'] = $this->generateBookingCode();
        }

        $booking = RentalBooking::create($validated);

        $this->syncOrderFromBooking($booking->fresh('order')->order);

        return redirect()
            ->route('rental-bookings.index')
            ->with('success', 'Booking berhasil ditambahkan dan status order sudah diselaraskan.');
    }

    public function edit(RentalBooking $rentalBooking)
    {
        $rentalBooking->load('order.user');

        $orders = Order::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.rental-booking.edit', compact('rentalBooking', 'orders'));
    }

    public function update(Request $request, RentalBooking $rentalBooking)
    {
        $validated = $this->validateBooking($request, $rentalBooking);

        foreach (['rental_start', 'rental_end', 'event_date', 'fitting_date', 'makeup_date'] as $dateField) {
            if (! $request->filled($dateField)) {
                $validated[$dateField] = $rentalBooking->{$dateField}
                    ? $rentalBooking->{$dateField}->format('Y-m-d')
                    : null;
            }
        }

        $oldStatus = $rentalBooking->booking_status;
        $newStatus = $validated['booking_status'];

        DB::transaction(function () use ($rentalBooking, $validated, $oldStatus, $newStatus) {
            $rentalBooking->update($validated);

            if ($oldStatus !== 'returned' && $newStatus === 'returned') {
                $this->processReturn($rentalBooking->fresh(), [
                    'returned_at' => now(),
                    'return_condition' => 'baik',
                    'return_stock_action' => 'restore_available',
                    'late_fee' => 0,
                    'damage_fee' => 0,
                    'return_notes' => $validated['notes'] ?? null,
                ]);
            } else {
                $this->syncOrderFromBooking($rentalBooking->fresh('order')->order);
            }
        });

        return redirect()
            ->route('rental-bookings.index')
            ->with('success', 'Booking berhasil diperbarui dan status order sudah diselaraskan.');
    }

    public function returnItems(Request $request, RentalBooking $rentalBooking)
    {
        $validated = $request->validate([
            'returned_at' => 'nullable|date',
            'return_condition' => 'required|in:baik,perlu_laundry,rusak_ringan,rusak_berat,hilang',
            'return_stock_action' => 'required|in:restore_available,hold_unavailable,reduce_total',
            'late_fee' => 'nullable|numeric|min:0',
            'damage_fee' => 'nullable|numeric|min:0',
            'return_notes' => 'nullable|string',
        ], [
            'return_condition.required' => 'Kondisi barang saat kembali wajib dipilih.',
            'return_stock_action.required' => 'Aksi stok pengembalian wajib dipilih.',
        ]);

        $this->processReturn($rentalBooking, $validated);

        return redirect()
            ->route('rental-bookings.index')
            ->with('success', 'Pengembalian barang berhasil diproses, stok diperbarui, dan order sudah diselesaikan.');
    }

    public function destroy(RentalBooking $rentalBooking)
    {
        $order = $rentalBooking->order;

        $rentalBooking->delete();

        $this->syncOrderFromBooking($order);

        return redirect()
            ->route('rental-bookings.index')
            ->with('success', 'Booking berhasil dihapus dan status order sudah diselaraskan.');
    }

    private function processReturn(RentalBooking $rentalBooking, array $data): void
    {
        DB::transaction(function () use ($rentalBooking, $data) {
            $booking = RentalBooking::query()
                ->whereKey($rentalBooking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->returned_at) {
                throw ValidationException::withMessages([
                    'returned_at' => 'Booking ini sudah pernah diproses pengembaliannya pada '.$booking->returned_at->format('d-m-Y H:i').'.',
                ]);
            }

            $booking->loadMissing([
                'order.orderItems.orderItemVariants.itemVariant',
            ]);

            $returnStockAction = $data['return_stock_action'];

            $returnedAt = ! empty($data['returned_at'])
                ? Carbon::parse($data['returned_at'])
                : now();

            foreach ($this->getOrderVariantRows($booking) as $row) {
                $variant = ItemVariant::query()
                    ->whereKey($row['variant_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $variant) {
                    continue;
                }

                $qty = (int) $row['qty'];

                $stockBefore = (int) $variant->stock;
                $availableBefore = (int) $variant->available_stock;

                $movementType = match ($returnStockAction) {
                    'restore_available' => 'return_restore_available',
                    'hold_unavailable' => 'return_hold_unavailable',
                    'reduce_total' => 'return_reduce_total',
                    default => 'return_update',
                };

                $movementNote = trim(
                    'Pengembalian booking '.$booking->booking_code.
                    '. Kondisi: '.($data['return_condition'] ?? '-').
                    '. '.($data['return_notes'] ?? '')
                );

                if ($returnStockAction === 'restore_available') {
                    $variant->update([
                        'available_stock' => min($stockBefore, $availableBefore + $qty),
                    ]);
                }

                if ($returnStockAction === 'hold_unavailable') {
                    $variant->update([
                        'available_stock' => min($stockBefore, $availableBefore),
                    ]);
                }

                if ($returnStockAction === 'reduce_total') {
                    $newTotal = max(0, $stockBefore - $qty);

                    $variant->update([
                        'stock' => $newTotal,
                        'available_stock' => min($newTotal, $availableBefore),
                    ]);
                }

                $variant->refresh();

                StockMovement::create([
                    'item_variant_id' => $variant->id,
                    'order_id' => $booking->order_id,
                    'rental_booking_id' => $booking->id,
                    'user_id' => Auth::id(),
                    'movement_type' => $movementType,
                    'quantity' => $qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => (int) $variant->stock,
                    'available_before' => $availableBefore,
                    'available_after' => (int) $variant->available_stock,
                    'notes' => $movementNote,
                ]);
            }

            $lateDays = 0;

            if ($booking->rental_end && $returnedAt->copy()->startOfDay()->gt($booking->rental_end->copy()->startOfDay())) {
                $lateDays = $booking->rental_end
                    ->copy()
                    ->startOfDay()
                    ->diffInDays($returnedAt->copy()->startOfDay());
            }

            $lateFee = (float) ($data['late_fee'] ?? 0);
            $damageFee = (float) ($data['damage_fee'] ?? 0);

            $booking->update([
                'booking_status' => 'returned',
                'returned_at' => $returnedAt,
                'returned_by' => Auth::id(),

                'return_condition' => $data['return_condition'],
                'return_stock_action' => $returnStockAction,
                'return_notes' => $data['return_notes'] ?? null,

                'late_days' => $lateDays,
                'late_fee' => $lateFee,
                'damage_fee' => $damageFee,
                'total_return_fee' => $lateFee + $damageFee,
            ]);

            if ($booking->order && ! in_array($booking->order->status, ['cancelled', 'completed'], true)) {
                $booking->order->update([
                    'status' => 'completed',
                ]);
            }
        });
    }

    private function syncOrderFromBooking(?Order $order): void
    {
        if (! $order) {
            return;
        }

        $order->loadMissing(['rentalBookings', 'payments']);

        $bookings = $order->rentalBookings;

        if ($bookings->isEmpty()) {
            return;
        }

        if ($bookings->every(fn ($booking) => $booking->booking_status === 'cancelled')) {
            $order->update(['status' => 'cancelled']);

            return;
        }

        if ($bookings->contains(fn ($booking) => $booking->booking_status === 'returned')) {
            $order->update(['status' => 'completed']);

            return;
        }

        if ($bookings->contains(fn ($booking) => $booking->booking_status === 'done')) {
            $order->update(['status' => 'completed']);

            return;
        }

        if ($bookings->contains(fn ($booking) => $booking->booking_status === 'picked_up')) {
            $order->update(['status' => 'in_progress']);

            return;
        }

        if ($bookings->contains(fn ($booking) => in_array($booking->booking_status, ['scheduled', 'rescheduled'], true))) {
            $paid = $order->payments->contains(fn ($payment) => $payment->payment_status === 'paid');
            $order->update(['status' => $paid ? 'booked' : 'confirmed']);

            return;
        }

        if ($bookings->contains(fn ($booking) => $booking->booking_status === 'pending')) {
            $paid = $order->payments->contains(fn ($payment) => $payment->payment_status === 'paid');
            $order->update(['status' => $paid ? 'confirmed' : 'pending']);
        }
    }

    private function getOrderVariantRows(RentalBooking $booking): array
    {
        $rows = [];

        foreach ($booking->order?->orderItems ?? [] as $orderItem) {
            foreach ($orderItem->orderItemVariants as $orderItemVariant) {
                if (! $orderItemVariant->item_variant_id || (int) $orderItemVariant->qty <= 0) {
                    continue;
                }

                $variantId = (int) $orderItemVariant->item_variant_id;

                if (! isset($rows[$variantId])) {
                    $rows[$variantId] = [
                        'variant_id' => $variantId,
                        'qty' => 0,
                    ];
                }

                $rows[$variantId]['qty'] += (int) $orderItemVariant->qty;
            }
        }

        return array_values($rows);
    }

    private function validateBooking(Request $request, ?RentalBooking $rentalBooking = null): array
    {
        return $request->validate([
            'order_id' => 'required|exists:orders,id',
            'booking_code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('rental_bookings', 'booking_code')->ignore($rentalBooking?->id),
            ],
            'event_type' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:50',
            'rental_start' => 'nullable|date',
            'rental_end' => 'nullable|date|after_or_equal:rental_start',
            'event_date' => 'nullable|date',
            'fitting_date' => 'nullable|date',
            'makeup_date' => 'nullable|date',
            'pickup_method' => 'nullable|string|max:255',
            'booking_status' => 'required|in:pending,scheduled,rescheduled,picked_up,done,cancelled,returned',
            'notes' => 'nullable|string',
        ], [
            'rental_end.after_or_equal' => 'Tanggal selesai sewa tidak boleh sebelum tanggal mulai sewa.',
        ]);
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BOOK-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (RentalBooking::where('booking_code', $code)->exists());

        return $code;
    }
}
