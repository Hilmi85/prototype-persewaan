<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Http\Requests\CheckoutRequest;
use App\Models\Bundle;
use App\Models\ContactSetting;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\OrderBundle;
use App\Models\OrderItem;
use App\Models\OrderItemVariant;
use App\Models\Payment;
use App\Models\RentalBooking;
use App\Models\Role;
use App\Models\ServiceAppointment;
use App\Models\User;
use App\Services\MakeupServiceAvailabilityService;
use App\Services\MidtransSnapService;
use App\Services\MidtransStatusService;
use App\Services\RentalAvailabilityService;
use App\Services\RentalPricingService;
use App\Services\RentalTermsService;
use App\Support\ItemOptions;
use App\Support\MakeupServiceOptions;
use App\Support\RentalOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly RentalAvailabilityService $availabilityService,
        private readonly RentalPricingService $pricingService,
        private readonly MidtransStatusService $midtransStatusService,
        private readonly MakeupServiceAvailabilityService $serviceAvailability
    ) {}

    public function showBundleCheckout(Bundle $bundle)
    {
        abort_if(! $bundle->is_active || $bundle->trashed(), 404);
        $this->loadBundle($bundle);

        $recommendationInput = session('recommendation_input', []);
        $checkoutToken = $this->checkoutToken('bundle.'.$bundle->id);
        $quote = null;

        if (! empty($recommendationInput['tanggal_mulai_sewa'])
            && ! empty($recommendationInput['tanggal_selesai_sewa'])) {
            $quote = $this->pricingService->bundleQuote(
                $bundle,
                (int) ($recommendationInput['jumlah'] ?? 1),
                $recommendationInput['tanggal_mulai_sewa'],
                $recommendationInput['tanggal_selesai_sewa']
            );
        }

        return view('customer.checkout-bundle', array_merge(
            compact('bundle', 'recommendationInput', 'checkoutToken', 'quote'),
            [
                'contact' => ContactSetting::where('is_active', true)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->first(),
                'formOptions' => $this->formOptions(),
            ]
        ));
    }

    public function storeBundleCheckout(CheckoutRequest $request, Bundle $bundle)
    {
        abort_if(! $bundle->is_active || $bundle->trashed(), 404);
        $this->assertCheckoutToken($request->validated('checkout_token'), 'bundle.'.$bundle->id);

        if ($existing = Order::where('checkout_token', $request->validated('checkout_token'))->first()) {
            return redirect()->route('checkout.success', $existing->order_code);
        }

        $this->loadBundle($bundle);
        if ($bundle->bundleItems->isEmpty()) {
            return back()->withInput()->with('error', 'Isi paket belum diatur oleh admin.');
        }

        $validated = $request->validated();
        $reference = (string) Str::uuid();

        try {
            $order = DB::transaction(function () use ($bundle, $validated): Order {
                $lockedBundle = Bundle::query()
                    ->whereKey($bundle->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->loadBundle($lockedBundle);

                $quantity = (int) $validated['quantity'];
                $hasRentalComponents = $lockedBundle->bundleItems->contains(
                    fn ($bundleItem) => $bundleItem->item
                        && ! $this->isService($bundleItem->item->item_type)
                );
                $quoteStart = $hasRentalComponents
                    ? $validated['rental_start']
                    : $validated['service_date'];
                $quoteEnd = $hasRentalComponents
                    ? $validated['rental_end']
                    : $validated['service_date'];
                $components = $this->prepareBundleComponents(
                    $lockedBundle,
                    $validated['bundle_variants'] ?? [],
                    $quoteStart,
                    $quoteEnd,
                    $quantity,
                    $validated
                );
                $quote = $this->pricingService->bundleQuote(
                    $lockedBundle,
                    $quantity,
                    $quoteStart,
                    $quoteEnd
                );

                if ($validated['payment_method'] === 'qris' && $quote['grand_total'] <= 0) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Paket Custom harus dikonfirmasi admin sebelum pembayaran QRIS.',
                    ]);
                }

                $user = $this->findOrCreateCustomer($validated);
                $order = $this->createOrder($user, $validated, $quote, [
                    'recommended_bundle_id' => $lockedBundle->id,
                    'recommendation_history_id' => session('recommendation_history_id'),
                    'jenis_acara' => $validated['jenis_acara'] ?: $lockedBundle->jenis_acara,
                    'kategori_adat' => $validated['kategori_adat'] ?: $lockedBundle->kategori_adat,
                    'gender' => $validated['gender'] ?: $lockedBundle->gender,
                ]);

                OrderBundle::create([
                    'order_id' => $order->id,
                    'bundle_id' => $lockedBundle->id,
                    'quantity' => $quantity,
                    'price' => $quote['unit_price'],
                    'total_price' => $quote['subtotal'],
                ]);

                foreach ($components as $component) {
                    $orderItem = OrderItem::create([
                        'order_id' => $order->id,
                        'item_id' => $component['item']->id,
                        'quantity' => $component['quantity'],
                        'price' => 0,
                        'tax' => 0,
                        'total_price' => 0,
                    ]);

                    if ($component['variant']) {
                        OrderItemVariant::create([
                            'order_item_id' => $orderItem->id,
                            'item_variant_id' => $component['variant']->id,
                            'qty' => $component['quantity'],
                            'unit_price' => 0,
                            'subtotal_price' => 0,
                        ]);
                    }

                    if ($component['is_service']) {
                        $this->createServiceAppointment(
                            $order,
                            $orderItem,
                            $component,
                            'bundle'
                        );
                    }
                }

                $this->createRentalBooking(
                    $order,
                    $validated,
                    $hasRentalComponents,
                    $components
                );
                $this->createPayment(
                    $order,
                    $validated['payment_method'],
                    $this->buildBundleSnapItems($lockedBundle, $quote)
                );

                return $order;
            }, 3);

            session()->forget('checkout_tokens.bundle.'.$bundle->id);

            return redirect()
                ->route('checkout.success', $order->order_code)
                ->with('success', 'Checkout paket berhasil dibuat.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (PaymentGatewayException $exception) {
            return back()->withInput()->with(
                'error',
                $exception->getMessage()
            );
        } catch (\Throwable $exception) {
            Log::error('Checkout bundle gagal.', [
                'reference' => $reference,
                'bundle_id' => $bundle->id,
                'exception' => $exception::class,
            ]);

            return back()->withInput()->with(
                'error',
                'Checkout gagal diproses. Referensi: '.$reference
            );
        }
    }

    public function showCartCheckout()
    {
        $cart = session('cart', []);
        $rentalDates = session('rental_dates');

        if (! $cart) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }
        [$baseItems, $cleanCart] = $this->buildCartItems($cart);
        if (! $baseItems) {
            return redirect()->route('cart.index')->with('error', 'Tidak ada item valid di keranjang.');
        }

        $hasRentalItems = collect($baseItems)->contains(
            fn (array $cartItem) => ! $cartItem['is_service']
        );
        $hasServiceItems = collect($baseItems)->contains(
            fn (array $cartItem) => $cartItem['is_service']
        );

        if ($hasRentalItems && ! $rentalDates) {
            return redirect()->route('cart.index')->with(
                'error',
                'Tanggal sewa belum dipilih untuk pakaian atau aksesoris.'
            );
        }

        session()->put('cart', $cleanCart);
        $quote = $this->pricingService->cartQuote(
            $baseItems,
            $rentalDates['rental_start'] ?? null,
            $rentalDates['rental_end'] ?? null
        );
        $cartItems = $quote['items'];
        $subtotal = $quote['subtotal'];
        $checkoutToken = $this->checkoutToken('cart');

        return view('customer.checkout-cart', array_merge(
            compact(
                'cartItems',
                'subtotal',
                'rentalDates',
                'quote',
                'checkoutToken',
                'hasRentalItems',
                'hasServiceItems'
            ),
            [
                'contact' => ContactSetting::where('is_active', true)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->first(),
                'formOptions' => $this->formOptions(),
            ]
        ));
    }

    public function storeCartCheckout(CheckoutRequest $request)
    {
        $this->assertCheckoutToken($request->validated('checkout_token'), 'cart');
        if ($existing = Order::where('checkout_token', $request->validated('checkout_token'))->first()) {
            return redirect()->route('checkout.success', $existing->order_code);
        }

        $cart = session('cart', []);
        if (! $cart) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        [$baseItems] = $this->buildCartItems($cart);
        $validated = $request->validated();
        $reference = (string) Str::uuid();

        try {
            $order = DB::transaction(function () use ($baseItems, $validated): Order {
                $hasRentalItems = collect($baseItems)->contains(
                    fn (array $cartItem) => ! $cartItem['is_service']
                );
                $lockedItems = $this->validateCartStockBeforeCheckout(
                    $baseItems,
                    $validated['rental_start'] ?? null,
                    $validated['rental_end'] ?? null
                );
                $quote = $this->pricingService->cartQuote(
                    $lockedItems,
                    $validated['rental_start'] ?? null,
                    $validated['rental_end'] ?? null
                );
                if ($validated['payment_method'] === 'qris'
                    && $quote['grand_total'] <= 0) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Pesanan dengan total Rp0 harus dikonfirmasi admin dan tidak dapat dibayar melalui QRIS.',
                    ]);
                }
                $user = $this->findOrCreateCustomer($validated);
                $order = $this->createOrder($user, $validated, $quote);

                foreach ($quote['items'] as $cartItem) {
                    $orderItem = OrderItem::create([
                        'order_id' => $order->id,
                        'item_id' => $cartItem['item']->id,
                        'quantity' => $cartItem['quantity'],
                        'price' => $cartItem['price'],
                        'tax' => 0,
                        'total_price' => $cartItem['total_price'],
                    ]);

                    if ($cartItem['variant']) {
                        OrderItemVariant::create([
                            'order_item_id' => $orderItem->id,
                            'item_variant_id' => $cartItem['variant']->id,
                            'qty' => $cartItem['quantity'],
                            'unit_price' => $cartItem['price'],
                            'subtotal_price' => $cartItem['total_price'],
                        ]);
                    }

                    if ($cartItem['is_service']) {
                        $this->createServiceAppointment(
                            $order,
                            $orderItem,
                            $cartItem,
                            'direct'
                        );
                    }
                }

                $this->createRentalBooking(
                    $order,
                    $validated,
                    $hasRentalItems,
                    $quote['items']
                );
                $this->createPayment(
                    $order,
                    $validated['payment_method'],
                    $this->buildCartSnapItems($quote['items'])
                );

                return $order;
            }, 3);

            session()->forget(['cart', 'rental_dates', 'checkout_tokens.cart']);

            return redirect()
                ->route('checkout.success', $order->order_code)
                ->with('success', 'Checkout keranjang berhasil dibuat.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (PaymentGatewayException $exception) {
            return back()->withInput()->with(
                'error',
                $exception->getMessage()
            );
        } catch (\Throwable $exception) {
            Log::error('Checkout keranjang gagal.', [
                'reference' => $reference,
                'exception' => $exception::class,
            ]);

            return back()->withInput()->with(
                'error',
                'Checkout gagal diproses. Referensi: '.$reference
            );
        }
    }

    public function success(string $orderCode)
    {
        $order = $this->orderDetails($orderCode);
        $payment = $order->payments->first();

        return view('customer.checkout-success', [
            'order' => $order,
            'payment' => $payment,
            'snapJsUrl' => app(MidtransSnapService::class)->snapJsUrl(),
            'midtransClientKey' => config('midtrans.client_key'),
            'receiptUrl' => $this->signedReceiptUrl($order),
        ]);
    }

    public function paymentStatus(string $orderCode)
    {
        $order = Order::with('payments')->where('order_code', $orderCode)->firstOrFail();
        $payment = $order->payments->first();

        if ($payment
            && $payment->method === 'qris'
            && $payment->payment_status === 'pending'
            && Cache::add(
                'midtrans-status-sync:'.$payment->id,
                true,
                now()->addSeconds((int) config('midtrans.status_sync_seconds', 15))
            )) {
            try {
                $payment = $this->midtransStatusService->synchronize($payment);
                $order->refresh();
            } catch (\Throwable $exception) {
                Log::notice('Sinkronisasi status Midtrans ditunda.', [
                    'order_code' => $order->order_code,
                    'exception' => $exception::class,
                    'gateway_message' => Str::limit($exception->getMessage(), 250),
                ]);
            }
        }

        $paymentStatus = $payment->payment_status ?? 'pending';

        return response()->json([
            'order_code' => $order->order_code,
            'order_status' => $order->status,
            'payment_status' => $paymentStatus,
            'payment_method' => $payment->method ?? $order->payment_method,
            'payment_status_label' => match ($paymentStatus) {
                'paid' => 'Pembayaran Berhasil',
                'failed' => 'Pembayaran Gagal',
                'expired' => 'Pembayaran Kedaluwarsa',
                'refunded' => 'Pembayaran Direfund',
                default => 'Menunggu Pembayaran',
            },
            'payment_status_class' => match ($paymentStatus) {
                'paid' => 'success',
                'failed', 'expired' => 'danger',
                'refunded' => 'info',
                default => 'warning text-dark',
            },
            'is_paid' => $paymentStatus === 'paid',
            'is_terminal' => in_array($paymentStatus, [
                'paid',
                'failed',
                'expired',
                'refunded',
            ], true),
            'receipt_url' => $this->signedReceiptUrl($order),
            'checked_at' => now()->format('d-m-Y H:i:s'),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function receipt(Request $request, string $orderCode)
    {
        if (! $request->hasValidSignature()) {
            return redirect()->route('order.track.index')->withErrors([
                'order_code' => 'Akses struk tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $order = $this->orderDetails($orderCode);

        return view('customer.receipt', [
            'order' => $order,
            'payment' => $order->payments->first(),
            'booking' => $order->rentalBookings->first(),
        ]);
    }

    private function createOrder(User $user, array $validated, array $quote, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code' => $this->generateCode('ORD', Order::class, 'order_code'),
            'checkout_token' => $validated['checkout_token'],
            'user_id' => $user->id,
            'recommendation_history_id' => session('recommendation_history_id'),
            'jenis_acara' => $validated['jenis_acara'],
            'kategori_adat' => $validated['kategori_adat'],
            'gender' => $validated['gender'],
            'butuh_rias' => (bool) $validated['butuh_rias'],
            'budget' => $validated['budget'],
            'package_quantity' => (int) $validated['quantity'],
            'rental_days' => $quote['rental_days'],
            'subtotal' => $quote['subtotal'],
            'tax' => $quote['tax'],
            'deposit_total' => $quote['deposit_total'],
            'additional_fee' => $quote['additional_fee'],
            'delivery_fee' => $quote['delivery_fee'],
            'discount_total' => $quote['discount_total'],
            'grand_total' => $quote['grand_total'],
            'status' => 'pending',
            'payment_method' => $validated['payment_method'],
            'note' => $validated['notes'],
            'event_location' => $validated['event_location'],
            'terms_accepted_at' => now(),
            'terms_snapshot' => app(RentalTermsService::class)->snapshot(),
        ], $overrides));
    }

    private function prepareBundleComponents(
        Bundle $bundle,
        array $selectedVariants,
        string $rentalStart,
        string $rentalEnd,
        int $packageQuantity,
        array $validated
    ): array {
        $components = [];

        foreach ($bundle->bundleItems as $bundleItem) {
            $item = $bundleItem->item;
            if (! $item || ! $item->is_active || $item->trashed()) {
                throw ValidationException::withMessages([
                    'bundle_items' => 'Salah satu isi paket sedang tidak aktif.',
                ]);
            }

            $quantity = max(1, (int) $bundleItem->quantity) * $packageQuantity;
            $variant = null;
            $isService = $this->isService($item->item_type);
            $serviceSchedule = null;

            if (! $isService) {
                $selectedVariantId = $selectedVariants[$item->id] ?? null;
                if (! $selectedVariantId) {
                    throw ValidationException::withMessages([
                        'bundle_variants.'.$item->id => 'Pilih varian untuk '.$item->name.'.',
                    ]);
                }

                $variant = ItemVariant::with('item')
                    ->where('item_id', $item->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find($selectedVariantId);
                if (! $variant) {
                    throw ValidationException::withMessages([
                        'bundle_variants.'.$item->id => 'Varian yang dipilih tidak tersedia.',
                    ]);
                }
                $this->availabilityService->ensureAvailable(
                    $variant,
                    $quantity,
                    $rentalStart,
                    $rentalEnd,
                    $item->name
                );
            } else {
                $item = Item::query()
                    ->whereKey($item->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();
                $serviceSchedule = $this->serviceAvailability->ensureAvailable(
                    $item,
                    (int) $validated['service_people_count'],
                    $validated['service_date'],
                    $validated['service_time']
                );
            }

            $components[] = [
                'item' => $item,
                'variant' => $variant,
                'quantity' => $quantity,
                'is_service' => $isService,
                'service_date' => $isService
                    ? $validated['service_date']
                    : null,
                'service_time' => $isService
                    ? $validated['service_time']
                    : null,
                'service_people_count' => $isService
                    ? (int) $validated['service_people_count']
                    : null,
                'service_location_type' => $isService
                    ? $validated['service_location_type']
                    : null,
                'service_location_address' => $isService
                    ? ($validated['service_location_address'] ?? null)
                    : null,
                'service_notes' => $isService
                    ? ($validated['notes'] ?? null)
                    : null,
                'service_schedule' => $serviceSchedule,
                'price' => 0,
                'total_price' => 0,
                'pricing_type' => $isService
                    ? MakeupServiceOptions::canonicalPricingType(
                        $item->service_pricing_type
                    )
                    : null,
            ];
        }

        return $components;
    }

    private function validateCartStockBeforeCheckout(
        array $cartItems,
        ?string $rentalStart,
        ?string $rentalEnd
    ): array {
        foreach ($cartItems as &$cartItem) {
            if ($cartItem['is_service']) {
                $service = Item::query()
                    ->whereKey($cartItem['item']->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();
                $cartItem['service_schedule'] = $this->serviceAvailability
                    ->ensureAvailable(
                        $service,
                        (int) $cartItem['service_people_count'],
                        $cartItem['service_date'],
                        $cartItem['service_time']
                    );
                $cartItem['item'] = $service;

                continue;
            }

            if (! $cartItem['variant'] || ! $rentalStart || ! $rentalEnd) {
                continue;
            }

            $variant = ItemVariant::with('item')
                ->where('item_id', $cartItem['item']->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($cartItem['variant']->id);
            if (! $variant) {
                throw ValidationException::withMessages([
                    'cart' => 'Varian '.$cartItem['item']->name.' tidak tersedia.',
                ]);
            }

            $this->availabilityService->ensureAvailable(
                $variant,
                (int) $cartItem['quantity'],
                $rentalStart,
                $rentalEnd,
                $cartItem['item']->name
            );
            $cartItem['variant'] = $variant;
        }
        unset($cartItem);

        return $cartItems;
    }

    private function createRentalBooking(
        Order $order,
        array $validated,
        bool $hasRentalItems,
        array $items = []
    ): RentalBooking {
        $firstService = collect($items)->first(
            fn (array $item) => (bool) ($item['is_service'] ?? false)
        );

        return RentalBooking::create([
            'order_id' => $order->id,
            'booking_code' => $this->generateCode('BOOK', RentalBooking::class, 'booking_code'),
            'event_type' => $validated['jenis_acara'],
            'gender' => $validated['gender'],
            'rental_start' => $hasRentalItems
                ? ($validated['rental_start'] ?? null)
                : null,
            'rental_end' => $hasRentalItems
                ? ($validated['rental_end'] ?? null)
                : null,
            'event_date' => $validated['event_date'],
            'makeup_date' => $firstService['service_date']
                ?? $validated['service_date']
                ?? $validated['makeup_date']
                ?? null,
            'booking_status' => 'pending',
            'notes' => $validated['notes'],
        ]);
    }

    private function createServiceAppointment(
        Order $order,
        OrderItem $orderItem,
        array $serviceItem,
        string $sourceType
    ): ServiceAppointment {
        $item = $serviceItem['item'];
        $schedule = $serviceItem['service_schedule']
            ?? $this->serviceAvailability->schedule(
                $item,
                $serviceItem['service_date'],
                $serviceItem['service_time']
            );
        $peopleCount = max(
            1,
            (int) ($serviceItem['service_people_count']
                ?? $serviceItem['quantity']
                ?? 1)
        );
        $pricingType = MakeupServiceOptions::canonicalPricingType(
            $serviceItem['pricing_type']
                ?? $item->service_pricing_type
        );

        return ServiceAppointment::create([
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'item_id' => $item->id,
            'appointment_code' => $this->generateCode(
                'APPT',
                ServiceAppointment::class,
                'appointment_code'
            ),
            'appointment_date' => $schedule['appointment_date'],
            'starts_at' => $schedule['starts_at'],
            'ends_at' => $schedule['ends_at'],
            'people_count' => $peopleCount,
            'duration_minutes' => $schedule['duration_minutes'],
            'pricing_type' => $pricingType,
            'unit_price' => $sourceType === 'bundle'
                ? 0
                : (int) ($serviceItem['price'] ?? $item->price),
            'subtotal' => $sourceType === 'bundle'
                ? 0
                : (int) ($serviceItem['total_price'] ?? 0),
            'location_type' => MakeupServiceOptions::canonicalLocationType(
                $serviceItem['service_location_type'] ?? null
            ),
            'location_address' => $serviceItem['service_location_address'] ?? null,
            'source_type' => $sourceType,
            'appointment_status' => 'pending',
            'notes' => $serviceItem['service_notes'] ?? null,
        ]);
    }

    private function createPayment(Order $order, string $method, array $itemDetails): Payment
    {
        $payment = Payment::firstOrCreate(
            ['idempotency_key' => 'payment:'.$order->id.':'.$method],
            [
                'order_id' => $order->id,
                'payment_code' => $this->generateCode('PAY', Payment::class, 'payment_code'),
                'method' => $method,
                'gateway_ref' => $method === 'qris' ? 'midtrans_snap' : 'manual_cash',
                'transaction_ref' => $method === 'qris' ? $order->order_code : null,
                'amount' => (int) round((float) $order->grand_total),
                'payment_status' => 'pending',
                'expired_at' => $method === 'qris' ? now()->addDay() : null,
            ]
        );

        if ($method === 'qris' && ! $payment->snap_token) {
            $payment = app(MidtransSnapService::class)->createQrisTransaction(
                $order->loadMissing('user'),
                $payment,
                $itemDetails
            );
        }

        return $payment;
    }

    private function buildCartItems(array $cart): array
    {
        $items = [];
        $clean = [];

        foreach ($cart as $key => $entry) {
            $item = Item::with('category')->where('is_active', true)
                ->find($entry['item_id'] ?? null);
            if (! $item) {
                continue;
            }

            $variant = null;
            if (! empty($entry['item_variant_id'])) {
                $variant = ItemVariant::where('item_id', $item->id)
                    ->where('is_active', true)
                    ->find($entry['item_variant_id']);
                if (! $variant) {
                    continue;
                }
            }

            $quantity = max(1, (int) ($entry['quantity'] ?? 1));
            $isService = $this->isService($item->item_type);

            if ($isService
                && (empty($entry['service_date'])
                    || empty($entry['service_time']))) {
                continue;
            }

            $serviceFields = $isService
                ? [
                    'service_date' => $entry['service_date'],
                    'service_time' => $entry['service_time'],
                    'service_people_count' => $quantity,
                    'service_location_type' => MakeupServiceOptions::canonicalLocationType(
                        $entry['service_location_type'] ?? null
                    ),
                    'service_location_address' => $entry['service_location_address'] ?? null,
                    'service_notes' => $entry['service_notes'] ?? null,
                ]
                : [];
            $items[] = array_merge([
                'item' => $item,
                'variant' => $isService ? null : $variant,
                'quantity' => $quantity,
                'is_service' => $isService,
            ], $serviceFields);
            $clean[$key] = [
                'item_id' => $item->id,
                'item_variant_id' => $isService ? null : $variant?->id,
                'quantity' => $quantity,
            ];
            if ($isService) {
                $clean[$key] = array_merge($clean[$key], $serviceFields);
            }
        }

        return [$items, $clean];
    }

    private function findOrCreateCustomer(array $validated): User
    {
        if (Auth::check()) {
            $user = Auth::user();
            $user->update([
                'fullname' => $validated['fullname'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?: $user->address,
            ]);

            return $user;
        }

        $customerRoleId = Role::where('role_name', 'customer')->value('id');
        $user = User::query()->where('phone', $validated['phone'])
            ->when($validated['email'], fn ($query, $email) => $query->orWhere('email', $email))
            ->first();

        if (! $user) {
            $user = new User([
                'username' => $this->uniqueUsername($validated['fullname']),
                'password' => bcrypt(Str::random(32)),
            ]);
        }

        $user->fill([
            'fullname' => $validated['fullname'],
            'email' => $validated['email'] ?: $user->email,
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?: $user->address,
            'role_id' => $user->role_id ?: $customerRoleId,
        ])->save();

        return $user;
    }

    private function buildBundleSnapItems(Bundle $bundle, array $quote): array
    {
        $items = [[
            'id' => 'BUNDLE-'.$bundle->id,
            'price' => $quote['unit_price'],
            'quantity' => $quote['quantity'] * $quote['duration_units'],
            'name' => Str::limit($bundle->bundle_name, 45, ''),
        ]];
        if ($quote['deposit_total'] > 0) {
            $items[] = [
                'id' => 'DEPOSIT-'.$bundle->id,
                'price' => (int) round($bundle->deposit),
                'quantity' => $quote['quantity'],
                'name' => Str::limit('Deposit '.$bundle->bundle_name, 45, ''),
            ];
        }

        return $items;
    }

    private function buildCartSnapItems(array $cartItems): array
    {
        return collect($cartItems)->map(function (array $cartItem): array {
            $variantLabel = $cartItem['variant']
                ? ' - '.trim(($cartItem['variant']->size ?? '').' '.($cartItem['variant']->color ?? ''))
                : '';

            return [
                'id' => $cartItem['item']->id.'-'.($cartItem['variant']->id ?? 'default'),
                'price' => (int) $cartItem['price'],
                'quantity' => $cartItem['is_service']
                    ? (int) $cartItem['billable_quantity']
                    : (int) $cartItem['quantity']
                        * (int) $cartItem['rental_periods'],
                'name' => Str::limit($cartItem['item']->name.$variantLabel, 45, ''),
            ];
        })->values()->all();
    }

    private function loadBundle(Bundle $bundle): void
    {
        $bundle->load([
            'bundleItems.item.category',
            'bundleItems.item.itemVariants' => fn ($query) => $query
                ->where('is_active', true)->orderBy('size')->orderBy('color'),
        ]);
    }

    private function formOptions(): array
    {
        return [
            'jenisAcara' => RentalOptions::jenisAcara(),
            'kategoriAdat' => RentalOptions::kategoriAdat(),
            'kategoriAdatRelevantEvents' => RentalOptions::kategoriAdatRelevantEvents(),
            'gender' => RentalOptions::gender(),
            'genderRelevantEvents' => RentalOptions::genderRelevantEvents(),
            'butuhRiasRelevantEvents' => RentalOptions::butuhRiasRelevantEvents(),
            'budget' => RentalOptions::budget(),
        ];
    }

    private function checkoutToken(string $scope): string
    {
        $key = 'checkout_tokens.'.$scope;
        if (! session()->has($key)) {
            session()->put($key, Str::random(64));
        }

        return session($key);
    }

    private function assertCheckoutToken(string $token, string $scope): void
    {
        if (! hash_equals((string) session('checkout_tokens.'.$scope), $token)) {
            throw ValidationException::withMessages([
                'checkout_token' => 'Sesi checkout tidak valid atau sudah digunakan. Muat ulang halaman.',
            ]);
        }
    }

    private function isService(?string $itemType): bool
    {
        return ItemOptions::isService($itemType);
    }

    private function generateCode(string $prefix, string $model, string $column): string
    {
        do {
            $code = $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
        } while ($model::query()->where($column, $code)->exists());

        return $code;
    }

    private function uniqueUsername(string $fullname): string
    {
        $base = Str::limit(Str::slug($fullname, '_') ?: 'customer', 20, '');
        do {
            $username = $base.'_'.strtolower(Str::random(6));
        } while (User::where('username', $username)->exists());

        return $username;
    }

    private function orderDetails(string $orderCode): Order
    {
        return Order::with([
            'user',
            'recommendedBundle',
            'recommendationHistory',
            'orderBundles.bundle.bundleItems.item',
            'orderItems.item.category',
            'orderItems.orderItemVariants.itemVariant',
            'payments',
            'rentalBookings',
            'serviceAppointments.item',
        ])->where('order_code', $orderCode)->firstOrFail();
    }

    private function signedReceiptUrl(Order $order): string
    {
        return URL::temporarySignedRoute(
            'checkout.receipt',
            now()->addHours(24),
            ['orderCode' => $order->order_code]
        );
    }
}
