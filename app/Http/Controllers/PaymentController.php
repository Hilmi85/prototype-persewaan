<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransNotificationService;
use App\Services\PaymentStateService;
use App\Support\AdminTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly MidtransNotificationService $notificationService,
        private readonly PaymentStateService $paymentStateService
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only([
            'search',
            'method',
            'payment_status',
            'date_from',
            'date_to',
            'per_page',
        ]);

        $payments = Payment::query()
            ->with(['order.user'])
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $search = trim($search);
                $query->where(function ($query) use ($search): void {
                    $query->where('payment_code', 'like', "%{$search}%")
                        ->orWhere('transaction_ref', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search): void {
                            $orderQuery->where('order_code', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($userQuery) use ($search): void {
                                    $userQuery->where('fullname', 'like', "%{$search}%")
                                        ->orWhere('phone', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('method', $method))
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        return view('admin.payment.index', compact('payments', 'filters'));
    }

    public function create()
    {
        $orders = Order::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.payment.create', compact('orders'));
    }

    /**
     * Admin hanya dapat mencatat pembayaran manual. Payment QRIS selalu
     * dibuat oleh checkout dan statusnya hanya berasal dari webhook sah.
     */
    public function store(Request $request)
    {
        $validated = $this->validateManualPayment($request);
        $payment = DB::transaction(function () use ($validated): Payment {
            $order = Order::lockForUpdate()->findOrFail($validated['order_id']);

            if ($order->payments()->exists()) {
                throw ValidationException::withMessages([
                    'order_id' => 'Order ini sudah memiliki payment. Perbarui payment yang ada.',
                ]);
            }

            return Payment::create([
                'idempotency_key' => 'manual:'.$order->id,
                'order_id' => $order->id,
                'payment_code' => $validated['payment_code'] ?: $this->generatePaymentCode(),
                'method' => 'tunai',
                'gateway_ref' => 'manual_cash',
                'amount' => $order->grand_total,
                'payment_status' => $validated['payment_status'],
                'paid_at' => $validated['payment_status'] === 'paid'
                    ? ($validated['paid_at'] ?? now())
                    : null,
                'proof_url' => $validated['proof_url'] ?? null,
            ]);
        }, 3);

        $this->paymentStateService->sync($payment);

        return redirect()->route('payments.index')->with(
            'success',
            'Pembayaran manual dicatat menggunakan nominal snapshot order.'
        );
    }

    public function edit(Payment $payment)
    {
        $payment->load('order.user');
        $orders = Order::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.payment.edit', compact('payment', 'orders'));
    }

    public function update(Request $request, Payment $payment)
    {
        if ($payment->method === 'qris') {
            return back()->with(
                'error',
                'Payment QRIS tidak dapat diubah manual. Status hanya diperbarui oleh webhook Midtrans.'
            );
        }

        $validated = $this->validateManualPayment($request, $payment);
        $order = Order::findOrFail($payment->order_id);

        $payment->update([
            'payment_code' => $validated['payment_code'] ?: $payment->payment_code,
            'amount' => $order->grand_total,
            'payment_status' => $validated['payment_status'],
            'paid_at' => $validated['payment_status'] === 'paid'
                ? ($validated['paid_at'] ?? $payment->paid_at ?? now())
                : null,
            'proof_url' => $validated['proof_url'] ?? $payment->proof_url,
        ]);
        $this->paymentStateService->sync($payment->fresh());

        return redirect()->route('payments.index')->with(
            'success',
            'Pembayaran manual diperbarui dan status pesanan diselaraskan.'
        );
    }

    public function destroy(Payment $payment)
    {
        if ($payment->method === 'qris' || $payment->payment_status === 'paid') {
            return back()->with(
                'error',
                'Payment gateway atau payment lunas tidak boleh dihapus untuk menjaga audit trail.'
            );
        }

        $payment->delete();

        return redirect()->route('payments.index')->with('success', 'Payment manual dihapus.');
    }

    public function midtransNotification(Request $request)
    {
        try {
            $result = $this->notificationService->process($request->all());

            return response()->json([
                'message' => $result['duplicate']
                    ? 'Notification already processed.'
                    : 'Notification processed.',
                'duplicate' => $result['duplicate'],
            ]);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
            $status = isset($errors['signature_key']) ? 403 : 422;

            Log::warning('Notifikasi Midtrans ditolak.', [
                'order_id' => $request->input('order_id'),
                'reason_fields' => array_keys($errors),
            ]);

            return response()->json([
                'message' => collect($errors)->flatten()->first(),
            ], $status);
        } catch (\Throwable $exception) {
            $reference = (string) Str::uuid();
            Log::error('Notifikasi Midtrans gagal diproses.', [
                'reference' => $reference,
                'order_id' => $request->input('order_id'),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Notification could not be processed.',
                'reference' => $reference,
            ], 500);
        }
    }

    private function validateManualPayment(Request $request, ?Payment $payment = null): array
    {
        return $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'payment_code' => [
                'nullable',
                'string',
                'max:255',
                'unique:payments,payment_code,'.$payment?->id,
            ],
            'method' => ['required', 'in:tunai'],
            // amount dari form sengaja tidak digunakan.
            'amount' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:pending,paid,failed,expired,refunded'],
            'paid_at' => ['nullable', 'date'],
            'proof_url' => ['nullable', 'string', 'max:255'],
        ], [
            'method.in' => 'Admin hanya dapat mencatat pembayaran manual/tunai.',
        ]);
    }

    private function generatePaymentCode(): string
    {
        do {
            $code = 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
        } while (Payment::where('payment_code', $code)->exists());

        return $code;
    }
}
