<?php

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemVariant;
use App\Models\Payment;
use App\Models\RecommendationHistory;
use App\Models\RecommendationRule;
use App\Models\RentalBooking;
use App\Models\Role;
use App\Models\User;
use App\Services\MidtransSnapService;
use App\Support\ItemOptions;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

function proposalAdmin(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::query()
            ->where('role_name', 'admin')
            ->value('id'),
    ], $overrides));
}

function proposalCustomer(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::query()
            ->where('role_name', 'customer')
            ->value('id'),
    ], $overrides));
}

function proposalOrder(User $customer, array $overrides = []): Order
{
    return Order::query()->create(array_merge([
        'order_code' => 'BB-ORDER-'.strtoupper(fake()->unique()->bothify('####??')),
        'user_id' => $customer->id,
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'package_quantity' => 1,
        'rental_days' => 1,
        'subtotal' => 850000,
        'tax' => 0,
        'deposit_total' => 250000,
        'additional_fee' => 0,
        'delivery_fee' => 0,
        'discount_total' => 0,
        'grand_total' => 1100000,
        'status' => 'pending',
        'payment_method' => 'tunai',
        'event_location' => 'Jombang',
        'terms_accepted_at' => now(),
    ], $overrides));
}

function proposalCheckoutPayload(
    string $token,
    Bundle $bundle,
    array $overrides = []
): array {
    $variantSelections = [];

    foreach ($bundle->bundleItems as $bundleItem) {
        if (ItemOptions::isService($bundleItem->item->item_type)) {
            continue;
        }

        $variantSelections[$bundleItem->item_id] = $bundleItem->item
            ->itemVariants()
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id');
    }

    $sequence = User::query()->count() + 1;
    $start = Carbon::today()->addDays(7 + $sequence);

    return array_merge([
        'checkout_token' => $token,
        'fullname' => 'Customer Black Box '.$sequence,
        'email' => 'blackbox'.$sequence.'@example.com',
        'phone' => '089900'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
        'address' => 'Kabupaten Jombang',
        'event_location' => 'Gedung Serbaguna Jombang',
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'quantity' => 1,
        'payment_method' => 'tunai',
        'event_date' => $start->toDateString(),
        'rental_start' => $start->toDateString(),
        'rental_end' => $start->copy()->addDay()->toDateString(),
        'makeup_date' => $start->toDateString(),
        'service_date' => $start->toDateString(),
        'service_time' => '08:00',
        'service_people_count' => 1,
        'service_location_type' => 'salon',
        'service_location_address' => null,
        'agree_terms' => 1,
        'notes' => 'Pengujian black-box proposal.',
        'bundle_variants' => $variantSelections,
    ], $overrides);
}

function proposalCheckoutBundle(
    Tests\TestCase $testCase,
    array $overrides = []
): Order {
    $bundle = Bundle::query()
        ->where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->with('bundleItems.item.itemVariants')
        ->firstOrFail();

    $testCase->get(route('checkout.bundle.show', $bundle))->assertOk();

    $token = session('checkout_tokens.bundle.'.$bundle->id);
    $response = $testCase->post(
        route('checkout.bundle.store', $bundle),
        proposalCheckoutPayload($token, $bundle, $overrides)
    );

    $order = Order::query()->latest('id')->firstOrFail();
    $response->assertRedirect(route('checkout.success', $order->order_code));

    return $order->fresh([
        'user',
        'orderBundles',
        'orderItems.orderItemVariants',
        'rentalBookings',
        'payments',
    ]);
}

test('BB-01 dashboard dan katalog menampilkan data aktif', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Kebaya Jawa Putri')
        ->assertSee('Paket Wisuda Putri');

    $this->get(route('catalog'))
        ->assertOk()
        ->assertSee('Kebaya Jawa Putri')
        ->assertSee('250.000');

    $this->actingAs(proposalAdmin())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard');
});

test('BB-02 form rekomendasi memproses lima input dan menampilkan paket sesuai rule', function (): void {
    $this->get(route('recommendation.index'))
        ->assertOk()
        ->assertSee('id="jenis_acara"', false)
        ->assertSee('id="kategori_adat"', false)
        ->assertSee('id="gender"', false)
        ->assertSee('name="butuh_rias"', false)
        ->assertSee('id="budget"', false);

    $this->postJson(route('recommendation.process'), [
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Rendah',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.matchedRule', 'WEDDING_JAVA_MAKEUP')
        ->assertJsonPath(
            'data.recommendedPackageName',
            'Paket Pengantin Jawa Lengkap'
        );

    expect(RecommendationHistory::query()
        ->where('matched_rule', 'WEDDING_JAVA_MAKEUP')
        ->exists())->toBeTrue();
});

test('BB-03 konfirmasi ketersediaan memperhitungkan stok dan booking bentrok', function (): void {
    $variant = ItemVariant::query()
        ->where('sku_code', 'KJP-S')
        ->firstOrFail();
    $start = Carbon::today()->addDays(10);
    $end = $start->copy()->addDay();

    $this->getJson(route('availability.variant', [
        'item_variant_id' => $variant->id,
        'rental_start' => $start->toDateString(),
        'rental_end' => $end->toDateString(),
        'quantity' => $variant->stock,
    ]))
        ->assertOk()
        ->assertJsonPath('available', true)
        ->assertJsonPath('available_stock', $variant->stock);

    $order = proposalOrder(proposalCustomer());
    $orderItem = OrderItem::query()->create([
        'order_id' => $order->id,
        'item_id' => $variant->item_id,
        'quantity' => 1,
        'price' => 250000,
        'tax' => 0,
        'total_price' => 250000,
    ]);
    OrderItemVariant::query()->create([
        'order_item_id' => $orderItem->id,
        'item_variant_id' => $variant->id,
        'qty' => 1,
        'unit_price' => 250000,
        'subtotal_price' => 250000,
    ]);
    RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'BB-BOOK-AVAILABILITY',
        'event_type' => 'Pernikahan',
        'gender' => 'Tidak Ditentukan',
        'rental_start' => $start,
        'rental_end' => $end,
        'event_date' => $start,
        'booking_status' => 'pending',
    ]);

    $this->getJson(route('availability.variant', [
        'item_variant_id' => $variant->id,
        'rental_start' => $start->toDateString(),
        'rental_end' => $end->toDateString(),
        'quantity' => $variant->stock,
    ]))
        ->assertOk()
        ->assertJsonPath('available', false)
        ->assertJsonPath('reserved_stock', 1)
        ->assertJsonPath('available_stock', $variant->stock - 1)
        ->assertJsonPath(
            'message',
            'Tidak tersedia / stok kurang untuk tanggal tersebut. '
                .'Sisa stok pada rentang tanggal ini: '
                .($variant->stock - 1).'.'
        );
});

test('BB-04 form customer menyimpan nama email telepon dan alamat', function (): void {
    $response = $this->post(route('register'), [
        'fullname' => 'Customer Black Box',
        'username' => 'customer_black_box',
        'phone' => '081234560099',
        'email' => 'customer.blackbox@example.com',
        'address' => 'Jalan Pengujian Nomor 13',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('home', absolute: false));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'fullname' => 'Customer Black Box',
        'username' => 'customer_black_box',
        'phone' => '081234560099',
        'email' => 'customer.blackbox@example.com',
        'address' => 'Jalan Pengujian Nomor 13',
        'role_id' => Role::query()->where('role_name', 'customer')->value('id'),
    ]);
});

test('BB-05 pemesanan bundle menyimpan paket item varian dan snapshot harga', function (): void {
    $bundle = Bundle::query()
        ->where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->firstOrFail();
    $order = proposalCheckoutBundle($this);

    expect($order->recommended_bundle_id)->toBe($bundle->id)
        ->and($order->orderBundles)->toHaveCount(1)
        ->and($order->orderBundles->first()->bundle_id)->toBe($bundle->id)
        ->and($order->orderItems->count())->toBeGreaterThan(0)
        ->and((int) $order->orderBundles->first()->price)
        ->toBe((int) $bundle->price)
        ->and((int) $order->grand_total)->toBeGreaterThan(0);
});

test('BB-06 checkout menyimpan booking dan jadwal sewa sesuai input customer', function (): void {
    $start = Carbon::today()->addDays(21);
    $end = $start->copy()->addDays(2);
    $order = proposalCheckoutBundle($this, [
        'event_date' => $start->copy()->addDay()->toDateString(),
        'rental_start' => $start->toDateString(),
        'rental_end' => $end->toDateString(),
        'makeup_date' => $start->toDateString(),
        'service_date' => $start->toDateString(),
    ]);
    $booking = $order->rentalBookings->first();

    expect($booking)->not->toBeNull()
        ->and($booking->event_type)->toBe('Pernikahan')
        ->and($booking->rental_start->toDateString())->toBe($start->toDateString())
        ->and($booking->rental_end->toDateString())->toBe($end->toDateString())
        ->and($booking->event_date->toDateString())
        ->toBe($start->copy()->addDay()->toDateString())
        ->and($booking->booking_status)->toBe('pending');
});

test('BB-07 checkout menampilkan dan memproses pembayaran tunai serta QRIS sandbox', function (): void {
    $bundle = Bundle::query()
        ->where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->firstOrFail();

    $this->get(route('checkout.bundle.show', $bundle))
        ->assertOk()
        ->assertSee('value="tunai"', false)
        ->assertSee('Tunai / Cash')
        ->assertSee('value="qris"', false)
        ->assertSee('QRIS Midtrans');

    $cashOrder = proposalCheckoutBundle($this);
    $cashPayment = $cashOrder->payments->first();
    expect($cashPayment->method)->toBe('tunai')
        ->and($cashPayment->gateway_ref)->toBe('manual_cash')
        ->and($cashPayment->payment_status)->toBe('pending')
        ->and((int) $cashPayment->amount)->toBe((int) $cashOrder->grand_total);

    $gateway = $this->mock(MidtransSnapService::class);
    $gateway->shouldReceive('createQrisTransaction')
        ->once()
        ->andReturnUsing(function (Order $order, Payment $payment): Payment {
            $payment->update([
                'snap_token' => 'black-box-sandbox-token',
                'redirect_url' => 'https://sandbox.midtrans.test/black-box',
                'transaction_ref' => $order->order_code,
            ]);

            return $payment->fresh();
        });

    $qrisStart = Carbon::today()->addDays(40);
    $qrisOrder = proposalCheckoutBundle($this, [
        'email' => 'blackbox-qris@example.com',
        'phone' => '081234560088',
        'payment_method' => 'qris',
        'event_date' => $qrisStart->toDateString(),
        'rental_start' => $qrisStart->toDateString(),
        'rental_end' => $qrisStart->copy()->addDay()->toDateString(),
        'makeup_date' => $qrisStart->toDateString(),
        'service_date' => $qrisStart->toDateString(),
    ]);
    $qrisPayment = $qrisOrder->payments->first();

    expect($qrisPayment->method)->toBe('qris')
        ->and($qrisPayment->gateway_ref)->toBe('midtrans_snap')
        ->and($qrisPayment->snap_token)->toBe('black-box-sandbox-token')
        ->and((int) $qrisPayment->amount)->toBe((int) $qrisOrder->grand_total);
});

test('BB-08 login memverifikasi admin dan mengarahkannya ke dashboard', function (): void {
    $admin = proposalAdmin([
        'email' => 'admin.blackbox@example.com',
        'password' => Hash::make('AdminBlackBox123!'),
    ]);

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password-salah',
    ])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'AdminBlackBox123!',
    ])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($admin);
});

test('BB-09 admin dapat menyimpan kategori item varian bundle dan rule', function (): void {
    $admin = proposalAdmin();

    $this->actingAs($admin)
        ->post(route('categories.store'), [
            'cat_name' => 'Pakaian Karnaval Black Box',
            'description' => 'Kategori hasil pengujian black-box.',
        ])
        ->assertRedirect(route('categories.index'));
    $category = Category::query()
        ->where('cat_name', 'Pakaian Karnaval Black Box')
        ->firstOrFail();

    $this->post(route('items.store'), [
        'name' => 'Kostum Karnaval Black Box',
        'description' => 'Item hasil pengujian black-box.',
        'price' => 375000,
        'category_id' => $category->id,
        'item_type' => 'pakaian',
        'adat_category' => 'Karnaval Nusantara',
        'gender' => 'Tidak Ditentukan',
        'is_active' => 1,
    ])->assertRedirect(route('items.index'));
    $item = Item::query()
        ->where('name', 'Kostum Karnaval Black Box')
        ->firstOrFail();

    $this->post(route('item-variants.store'), [
        'item_id' => $item->id,
        'size' => 'All Size',
        'color' => 'Merah Emas',
        'stock' => 4,
        'daily_price' => 375000,
        'is_active' => 1,
    ])->assertRedirect(route('item-variants.index'));
    $variant = ItemVariant::query()
        ->where('item_id', $item->id)
        ->firstOrFail();

    $this->post(route('bundles.store'), [
        'bundle_code' => 'BB_CARNIVAL_PACKAGE',
        'bundle_name' => 'Paket Karnaval Black Box',
        'description' => 'Paket hasil pengujian black-box.',
        'package_category' => 'Lainnya',
        'jenis_acara' => 'Lainnya',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => 0,
        'budget_category' => 'Tinggi',
        'price' => 475000,
        'deposit' => 100000,
        'rental_duration_days' => 1,
        'terms_conditions' => 'Dikembalikan sesuai jadwal.',
        'is_custom' => 0,
        'is_active' => 1,
        'bundle_items' => [$item->id],
        'item_quantities' => [$item->id => 1],
        'item_required' => [$item->id => 1],
    ])->assertRedirect(route('bundles.index'));
    $bundle = Bundle::query()
        ->where('bundle_code', 'BB_CARNIVAL_PACKAGE')
        ->firstOrFail();

    $this->post(route('recommendation-rules.store'), [
        'rule_code' => 'BB_CARNIVAL_RULE',
        'rule_name' => 'Rule Karnaval Black Box',
        'bundle_id' => $bundle->id,
        'jenis_acara' => 'Lainnya',
        'kategori_adat' => null,
        'gender' => null,
        'butuh_rias' => null,
        'budget' => 'Tinggi',
        'priority' => 500,
        'is_active' => 1,
        'notes' => 'Rule hasil pengujian black-box.',
    ])->assertRedirect(route('recommendation-rules.index'));

    expect($variant->stock)->toBe(4)
        ->and($variant->available_stock)->toBe(4)
        ->and($bundle->items()->whereKey($item->id)->exists())->toBeTrue()
        ->and(RecommendationRule::query()
            ->where('rule_code', 'BB_CARNIVAL_RULE')
            ->where('bundle_id', $bundle->id)
            ->where('is_active', true)
            ->exists())->toBeTrue();
});

test('BB-10 admin melihat order dan booking yang masuk', function (): void {
    $admin = proposalAdmin();
    $customer = proposalCustomer([
        'fullname' => 'Customer Daftar Black Box',
    ]);
    $order = proposalOrder($customer, [
        'order_code' => 'BB-ORDER-LIST-001',
    ]);
    RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'BB-BOOK-LIST-001',
        'event_type' => 'Pernikahan',
        'gender' => 'Tidak Ditentukan',
        'rental_start' => Carbon::today()->addDays(5),
        'rental_end' => Carbon::today()->addDays(6),
        'event_date' => Carbon::today()->addDays(5),
        'booking_status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('orders.index', ['search' => 'BB-ORDER-LIST-001']))
        ->assertOk()
        ->assertSee('BB-ORDER-LIST-001')
        ->assertSee('Customer Daftar Black Box');

    $this->get(route('rental-bookings.index', [
        'search' => 'BB-BOOK-LIST-001',
    ]))
        ->assertOk()
        ->assertSee('BB-BOOK-LIST-001')
        ->assertSee('BB-ORDER-LIST-001');
});

test('BB-11 verifikasi pembayaran tunai memperbarui payment order dan booking', function (): void {
    $admin = proposalAdmin();
    $order = proposalOrder(proposalCustomer());
    $booking = RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'BB-BOOK-PAYMENT-001',
        'event_type' => 'Pernikahan',
        'gender' => 'Tidak Ditentukan',
        'rental_start' => Carbon::today()->addDays(8),
        'rental_end' => Carbon::today()->addDays(9),
        'event_date' => Carbon::today()->addDays(8),
        'booking_status' => 'pending',
    ]);
    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'payment_code' => 'BB-PAYMENT-VERIFY-001',
        'idempotency_key' => 'bb-payment-verify-001',
        'method' => 'tunai',
        'gateway_ref' => 'manual_cash',
        'amount' => $order->grand_total,
        'payment_status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->put(route('payments.update', $payment), [
            'order_id' => $order->id,
            'payment_code' => $payment->payment_code,
            'method' => 'tunai',
            'amount' => 1,
            'payment_status' => 'paid',
            'paid_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect(route('payments.index'));

    expect($payment->fresh()->payment_status)->toBe('paid')
        ->and((int) $payment->fresh()->amount)->toBe((int) $order->grand_total)
        ->and($order->fresh()->status)->toBe('confirmed')
        ->and($booking->fresh()->booking_status)->toBe('scheduled');
});

test('BB-12 perubahan status order tersimpan dan disinkronkan ke booking', function (): void {
    $admin = proposalAdmin();
    $order = proposalOrder(proposalCustomer(), [
        'order_code' => 'BB-ORDER-STATUS-001',
        'status' => 'confirmed',
    ]);
    $booking = RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'BB-BOOK-STATUS-001',
        'event_type' => 'Pernikahan',
        'gender' => 'Tidak Ditentukan',
        'rental_start' => Carbon::today()->addDays(8),
        'rental_end' => Carbon::today()->addDays(9),
        'event_date' => Carbon::today()->addDays(8),
        'booking_status' => 'scheduled',
    ]);

    $this->actingAs($admin)
        ->post(route('orders.updateStatus', $order), [
            'status' => 'in_progress',
        ])
        ->assertRedirect(route('orders.show', $order));
    expect($order->fresh()->status)->toBe('in_progress')
        ->and($booking->fresh()->booking_status)->toBe('picked_up');

    $this->post(route('orders.updateStatus', $order), [
        'status' => 'completed',
    ])->assertRedirect(route('orders.show', $order));
    expect($order->fresh()->status)->toBe('completed')
        ->and($booking->fresh()->booking_status)->toBe('done');
});

test('BB-13 laporan menampilkan transaksi tersimpan dan dapat diekspor PDF', function (): void {
    $admin = proposalAdmin();
    $order = proposalOrder(proposalCustomer(), [
        'order_code' => 'BB-REPORT-ORDER-001',
        'status' => 'completed',
    ]);
    Payment::query()->create([
        'order_id' => $order->id,
        'payment_code' => 'BB-REPORT-PAYMENT-001',
        'idempotency_key' => 'bb-report-payment-001',
        'method' => 'tunai',
        'gateway_ref' => 'manual_cash',
        'amount' => $order->grand_total,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);
    RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'BB-REPORT-BOOKING-001',
        'event_type' => 'Pernikahan',
        'gender' => 'Tidak Ditentukan',
        'rental_start' => today(),
        'rental_end' => today(),
        'event_date' => today(),
        'booking_status' => 'done',
    ]);

    $filters = [
        'date_from' => today()->subDay()->toDateString(),
        'date_to' => today()->addDay()->toDateString(),
        'status' => 'completed',
        'payment_method' => 'tunai',
    ];

    $this->actingAs($admin)
        ->get(route('reports.index', $filters))
        ->assertOk()
        ->assertSee('BB-REPORT-ORDER-001')
        ->assertViewHas(
            'transactionSummary',
            fn (array $summary): bool => $summary['total_orders'] === 1
                && $summary['paid_count'] === 1
                && (int) $summary['paid_revenue']
                    === (int) $order->grand_total
        );

    $this->get(route('reports.transactions.pdf', $filters))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload();
});
