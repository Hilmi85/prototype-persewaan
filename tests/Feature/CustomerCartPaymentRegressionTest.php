<?php

use App\Exceptions\PaymentGatewayException;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\MidtransSnapService;
use App\Services\MidtransStatusService;
use App\Services\RentalPricingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

test('navbar menandai halaman customer yang sedang aktif', function (): void {
    $item = Item::query()->where('name', 'Beskap Jawa Putra')->firstOrFail();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('nav-item nav-link nav-brand-link active is-current', false)
        ->assertSee('aria-current="page"', false);

    $this->get(route('catalog.show', $item))
        ->assertOk()
        ->assertSee('dropdown-toggle active is-current', false)
        ->assertSee('dropdown-item active', false);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('qs-desktop-cart position-relative rounded-circle d-none d-xl-inline-flex active is-current', false);
});

test('tambah item memakai satu tarif untuk masa sewa sampai tiga hari', function (): void {
    $item = Item::query()
        ->where('name', 'Beskap Jawa Putra')
        ->with('itemVariants')
        ->firstOrFail();
    $variant = $item->itemVariants->firstWhere('is_active', true);
    $start = Carbon::today()->addDays(60);
    $end = $start->copy()->addDays(2);

    expect($variant)->not->toBeNull()
        ->and((int) $variant->daily_price)->toBe(275000);

    $this->post(route('cart.add', $item), [
        'item_variant_id' => $variant->id,
        'quantity' => 1,
        'rental_start' => $start->toDateString(),
        'rental_end' => $end->toDateString(),
        // Nilai palsu ini tidak digunakan oleh controller.
        'price' => 1,
    ])
        ->assertRedirect(route('catalog.show', $item))
        ->assertSessionHas('success');

    $this->assertEquals([
        $item->id.'-'.$variant->id => [
            'item_id' => $item->id,
            'item_variant_id' => $variant->id,
            'quantity' => 1,
        ],
    ], session('cart'));

    $this->get(route('catalog.show', $item))
        ->assertOk()
        ->assertSee('Item berhasil ditambahkan ke keranjang');

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Harga sewa per 3 hari')
        ->assertSee('Rp275.000')
        ->assertSee('× 1 periode', false)
        ->assertSee('3 hari sewa');
});

test('tarif barang bertambah pada setiap blok tiga hari', function (): void {
    $item = Item::query()
        ->where('name', 'Beskap Jawa Putra')
        ->with('itemVariants')
        ->firstOrFail();
    $variant = $item->itemVariants->firstWhere('is_active', true);
    $start = Carbon::today()->addDays(70);
    $pricing = app(RentalPricingService::class);
    $cartItems = [[
        'item' => $item,
        'variant' => $variant,
        'quantity' => 2,
    ]];

    $threeDays = $pricing->cartQuote(
        $cartItems,
        $start->toDateString(),
        $start->copy()->addDays(2)->toDateString()
    );
    $fourDays = $pricing->cartQuote(
        $cartItems,
        $start->toDateString(),
        $start->copy()->addDays(3)->toDateString()
    );

    expect($threeDays['rental_days'])->toBe(3)
        ->and($threeDays['rental_periods'])->toBe(1)
        ->and($threeDays['subtotal'])->toBe(275000 * 2)
        ->and($fourDays['rental_days'])->toBe(4)
        ->and($fourDays['rental_periods'])->toBe(2)
        ->and($fourDays['subtotal'])->toBe(275000 * 2 * 2);
});

test('checkout cart menampilkan data acara dan satu pilihan pembayaran yang lengkap', function (): void {
    $item = Item::query()
        ->where('name', 'Beskap Jawa Putra')
        ->with('itemVariants')
        ->firstOrFail();
    $variant = $item->itemVariants->firstWhere('is_active', true);
    $start = Carbon::today()->addDays(61);

    $this->post(route('cart.add', $item), [
        'item_variant_id' => $variant->id,
        'quantity' => 1,
        'rental_start' => $start->toDateString(),
        'rental_end' => $start->copy()->addDays(2)->toDateString(),
    ])->assertRedirect(route('catalog.show', $item));

    $checkoutResponse = $this->get(route('checkout.cart.show'))
        ->assertOk()
        ->assertSee('name="event_location"', false)
        ->assertSee('name="payment_method"', false)
        ->assertSee('Tunai / Cash')
        ->assertSee('QRIS Midtrans')
        ->assertSee('Mulai Sewa Barang')
        ->assertSee('Selesai Sewa Barang')
        ->assertSee('Gender Target')
        ->assertSee('Membutuhkan Jasa Rias?')
        ->assertSee('Ketentuan Pesanan');

    expect(substr_count(
        $checkoutResponse->getContent(),
        'name="payment_method"'
    ))->toBe(1);
});

test('detail item menampilkan estimator harga yang bersumber dari varian database', function (): void {
    $item = Item::query()
        ->where('name', 'Kebaya Jawa Putri')
        ->with('itemVariants')
        ->firstOrFail();
    $variant = $item->itemVariants->firstWhere('is_active', true);
    $otherVariant = $item->itemVariants->first(
        fn ($candidate) => $candidate->id !== $variant->id
    );

    $variant->update([
        'daily_price' => 100000,
        'available_stock' => 0,
    ]);
    $otherVariant->update([
        'daily_price' => 250000,
        'available_stock' => 2,
    ]);

    $this->get(route('catalog.show', $item))
        ->assertOk()
        ->assertSee('id="item-current-price"', false)
        ->assertSee('id="estimate-total"', false)
        ->assertSee('data-starting-price="250000"', false)
        ->assertSee('data-price="250000"', false)
        ->assertDontSee('data-price="100000"', false)
        ->assertSee('Harga per 3 hari');
});

test('halaman pembayaran QRIS memakai Snap embed resmi dan menyediakan fallback', function (): void {
    $customer = User::query()->create([
        'fullname' => 'Customer QRIS Regression',
        'email' => 'qris-regression@example.test',
        'phone' => '081234567890',
        'address' => 'Alamat pengujian',
    ]);
    $order = Order::query()->create([
        'order_code' => 'QRIS-REGRESSION-001',
        'user_id' => $customer->id,
        'subtotal' => 250000,
        'grand_total' => 250000,
        'status' => 'pending',
        'payment_method' => 'qris',
    ]);
    Payment::query()->create([
        'order_id' => $order->id,
        'payment_code' => 'PAY-QRIS-REGRESSION-001',
        'idempotency_key' => 'qris-regression-001',
        'method' => 'qris',
        'gateway_ref' => 'midtrans_snap',
        'transaction_ref' => $order->order_code,
        'amount' => 250000,
        'payment_status' => 'pending',
        'snap_token' => 'sandbox-snap-token',
        'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/token',
    ]);

    $this->get(route('checkout.success', $order->order_code))
        ->assertOk()
        ->assertSee('embedId:', false)
        ->assertDontSee('uiMode', false)
        ->assertSee('Cara menguji QRIS Sandbox')
        ->assertSee('QRIS Simulator resmi Midtrans')
        ->assertSee('id="verify-payment-status"', false)
        ->assertSee('Buka Pembayaran Midtrans')
        ->assertSee('id="snap-error"', false);
});

test('konfigurasi checkout QRIS hanya mengirim channel generic other qris', function (): void {
    config()->set('midtrans.qris_channels', [
        'other_qris',
        'gopay',
        'shopeepay',
    ]);

    $method = new ReflectionMethod(MidtransSnapService::class, 'qrisChannels');

    expect($method->invoke(app(MidtransSnapService::class)))
        ->toBe(['other_qris']);
});

test('konfigurasi checkout QRIS menolak channel tanpa other qris', function (): void {
    config()->set('midtrans.qris_channels', ['gopay']);

    $method = new ReflectionMethod(MidtransSnapService::class, 'qrisChannels');

    expect(fn () => $method->invoke(app(MidtransSnapService::class)))
        ->toThrow(
            PaymentGatewayException::class,
            'MIDTRANS_QRIS_CHANNELS=other_qris'
        );
});

test('sinkronisasi status Midtrans memverifikasi payload dan melunasi order satu kali', function (): void {
    config()->set('midtrans.server_key', 'server-key-for-regression-test');

    $customer = User::query()->create([
        'fullname' => 'Customer Status QRIS',
        'email' => 'qris-status@example.test',
    ]);
    $order = Order::query()->create([
        'order_code' => 'QRIS-STATUS-001',
        'user_id' => $customer->id,
        'subtotal' => 250000,
        'grand_total' => 250000,
        'status' => 'pending',
        'payment_method' => 'qris',
    ]);
    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'payment_code' => 'PAY-QRIS-STATUS-001',
        'idempotency_key' => 'qris-status-regression-001',
        'method' => 'qris',
        'gateway_ref' => 'midtrans_snap',
        'transaction_ref' => $order->order_code,
        'amount' => 250000,
        'payment_status' => 'pending',
    ]);
    $payload = [
        'order_id' => $order->order_code,
        'transaction_id' => 'midtrans-transaction-regression',
        'transaction_status' => 'settlement',
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'fraud_status' => 'accept',
        'payment_type' => 'qris',
    ];
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id']
            .$payload['status_code']
            .$payload['gross_amount']
            .config('midtrans.server_key')
    );

    $gateway = $this->mock(MidtransSnapService::class);
    $gateway->shouldReceive('transactionStatus')
        ->once()
        ->with($order->order_code)
        ->andReturn($payload);

    $service = app(MidtransStatusService::class);
    $service->synchronize($payment);
    $service->synchronize($payment->fresh());

    expect($payment->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('confirmed')
        ->and($payment->events()->count())->toBe(1);

    $this->getJson(route('checkout.payment.status', $order->order_code))
        ->assertOk()
        ->assertJsonPath('payment_status', 'paid')
        ->assertJsonPath('is_paid', true)
        ->assertJsonPath('is_terminal', true);
});
