<?php

use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\ServiceAppointment;
use App\Services\PaymentStateService;
use App\Services\RentalPricingService;
use App\Support\ItemOptions;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

function makeupServiceForTest(array $attributes = []): Item
{
    $service = Item::query()
        ->where('item_type', ItemOptions::TYPE_MAKEUP_SERVICE)
        ->where('price', '>', 0)
        ->orderBy('id')
        ->firstOrFail();

    $service->update(array_merge([
        'service_pricing_type' => 'per_person',
        'service_duration_minutes' => 90,
        'service_slot_capacity' => 5,
        'is_active' => true,
    ], $attributes));

    return $service->fresh();
}

function addMakeupServiceForTest(
    Tests\TestCase $testCase,
    Item $service,
    string $date,
    string $time = '10:00',
    int $people = 2
): void {
    $testCase->post(route('cart.add', $service), [
        'service_date' => $date,
        'service_time' => $time,
        'service_people_count' => $people,
        'service_location_type' => 'salon',
        'service_location_address' => null,
        'service_notes' => 'Natural makeup.',
    ])
        ->assertRedirect(route('catalog.show', $service))
        ->assertSessionHas('success');
}

function checkoutMakeupServiceForTest(
    Tests\TestCase $testCase,
    string $date,
    array $overrides = []
): Order {
    $testCase->get(route('checkout.cart.show'))->assertOk();
    $token = session('checkout_tokens.cart');

    $response = $testCase->post(route('checkout.cart.store'), array_merge([
        'checkout_token' => $token,
        'fullname' => 'Customer Jasa Rias',
        'email' => 'rias@example.com',
        'phone' => '081234567899',
        'address' => 'Jombang',
        'event_location' => 'Quin Salon',
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'quantity' => 1,
        'payment_method' => 'tunai',
        'event_date' => $date,
        'makeup_date' => null,
        'agree_terms' => 1,
        'notes' => 'Pesanan jasa rias tanpa barang sewaan.',
        'price' => 1,
        'subtotal' => 1,
        'grand_total' => 1,
    ], $overrides));

    $order = Order::query()->latest('id')->firstOrFail();
    $response->assertRedirect(route('checkout.success', $order->order_code));

    return $order->fresh([
        'orderItems',
        'rentalBookings',
        'serviceAppointments.item',
        'payments',
    ]);
}

test('form detail jasa rias memakai jadwal layanan dan tidak meminta rentang sewa', function (): void {
    $service = makeupServiceForTest();

    $this->get(route('catalog.show', $service))
        ->assertOk()
        ->assertSee('name="service_date"', false)
        ->assertSee('name="service_time"', false)
        ->assertSee('name="service_people_count"', false)
        ->assertSee('name="service_location_type"', false)
        ->assertSee('name="service_notes"', false)
        ->assertDontSee('name="rental_start"', false)
        ->assertDontSee('name="rental_end"', false);
});

test('jasa rias dapat masuk keranjang tanpa tanggal sewa dan dihitung per orang', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $date = Carbon::today()->addDays(5)->toDateString();

    addMakeupServiceForTest($this, $service, $date, '10:00', 2);

    $cart = session('cart');
    expect($cart)->toHaveCount(1)
        ->and(session('rental_dates'))->toBeNull()
        ->and((int) collect($cart)->first()['quantity'])->toBe(2);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('500.000')
        ->assertSee('2 orang')
        ->assertSee('pukul 10:00');

    $checkoutResponse = $this->get(route('checkout.cart.show'))
        ->assertOk()
        ->assertSee('Jadwal jasa rias telah dipilih')
        ->assertSee('name="event_location"', false)
        ->assertSee('name="payment_method"', false)
        ->assertSee('Tunai / Cash')
        ->assertSee('QRIS Midtrans')
        ->assertDontSee('Mulai Sewa Barang')
        ->assertDontSee('Selesai Sewa Barang');

    expect(substr_count(
        $checkoutResponse->getContent(),
        'name="payment_method"'
    ))->toBe(1);
});

test('harga per sesi tidak dikalikan jumlah orang maupun hari sewa', function (): void {
    $service = makeupServiceForTest([
        'price' => 400000,
        'service_pricing_type' => 'per_session',
        'service_slot_capacity' => 8,
    ]);

    $quote = app(RentalPricingService::class)->cartQuote([
        [
            'item' => $service,
            'variant' => null,
            'quantity' => 5,
            'is_service' => true,
        ],
    ], null, null);

    expect($quote['subtotal'])->toBe(400000)
        ->and($quote['rental_days'])->toBe(1)
        ->and($quote['items'][0]['billable_quantity'])->toBe(1)
        ->and($quote['items'][0]['rental_days'])->toBeNull();
});

test('checkout cart menolak lokasi acara dan metode pembayaran yang kosong', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $date = Carbon::today()->addDays(6)->toDateString();
    addMakeupServiceForTest($this, $service, $date, '08:30', 1);

    $this->get(route('checkout.cart.show'))->assertOk();

    $this->post(route('checkout.cart.store'), [
        'checkout_token' => session('checkout_tokens.cart'),
        'fullname' => 'Customer Validasi Checkout',
        'email' => 'validasi-checkout@example.com',
        'phone' => '081234567812',
        'address' => 'Alamat domisili customer',
        'jenis_acara' => 'Pesta',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'quantity' => 1,
        'event_date' => $date,
        'agree_terms' => 1,
    ])->assertSessionHasErrors([
        'event_location',
        'payment_method',
    ]);

    expect(Order::count())->toBe(0);
});

test('tanggal acara tidak boleh mendahului jadwal jasa rias di keranjang', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $serviceDate = Carbon::today()->addDays(7);
    addMakeupServiceForTest(
        $this,
        $service,
        $serviceDate->toDateString(),
        '08:30',
        1
    );

    $this->get(route('checkout.cart.show'))->assertOk();

    $this->post(route('checkout.cart.store'), [
        'checkout_token' => session('checkout_tokens.cart'),
        'fullname' => 'Customer Validasi Jadwal',
        'email' => 'validasi-jadwal@example.com',
        'phone' => '081234567813',
        'address' => 'Alamat customer',
        'event_location' => 'Lokasi acara',
        'jenis_acara' => 'Pesta',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'quantity' => 1,
        'payment_method' => 'tunai',
        'event_date' => $serviceDate->copy()->subDay()->toDateString(),
        'agree_terms' => 1,
    ])->assertSessionHasErrors('event_date');

    expect(Order::count())->toBe(0);
});

test('QRIS tidak tersedia untuk checkout cart dengan total nol', function (): void {
    $service = Item::query()
        ->where('item_type', ItemOptions::TYPE_MAKEUP_SERVICE)
        ->where('price', 0)
        ->firstOrFail();
    $service->update([
        'service_pricing_type' => 'per_session',
        'service_duration_minutes' => 60,
        'service_slot_capacity' => 2,
        'is_active' => true,
    ]);
    $date = Carbon::today()->addDays(8)->toDateString();
    addMakeupServiceForTest($this, $service, $date, '08:00', 1);

    $this->get(route('checkout.cart.show'))
        ->assertOk()
        ->assertSee('belum tersedia untuk total Rp0')
        ->assertSee('value="qris"', false)
        ->assertSee('disabled', false);

    $this->post(route('checkout.cart.store'), [
        'checkout_token' => session('checkout_tokens.cart'),
        'fullname' => 'Customer Total Nol',
        'email' => 'total-nol@example.com',
        'phone' => '081234567815',
        'address' => 'Alamat customer',
        'event_location' => 'Lokasi acara',
        'jenis_acara' => 'Pesta',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Custom',
        'quantity' => 1,
        'payment_method' => 'qris',
        'event_date' => $date,
        'agree_terms' => 1,
    ])->assertSessionHasErrors('payment_method');

    expect(Order::count())->toBe(0);
});

test('checkout jasa rias membuat appointment dan snapshot harga tanpa rentang sewa', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $date = Carbon::today()->addDays(6)->toDateString();
    addMakeupServiceForTest($this, $service, $date, '09:30', 2);

    $order = checkoutMakeupServiceForTest($this, $date);
    $booking = $order->rentalBookings->first();
    $appointment = $order->serviceAppointments->first();

    expect($order->grand_total)->toEqual('500000.00')
        ->and($order->orderItems->first()->price)->toEqual('250000.00')
        ->and($order->orderItems->first()->total_price)->toEqual('500000.00')
        ->and($booking->rental_start)->toBeNull()
        ->and($booking->rental_end)->toBeNull()
        ->and($appointment)->not->toBeNull()
        ->and($appointment->people_count)->toBe(2)
        ->and($appointment->starts_at->format('Y-m-d H:i'))->toBe($date.' 09:30')
        ->and($appointment->subtotal)->toEqual('500000.00');

    $service->update(['price' => 900000]);
    expect($order->fresh()->orderItems()->first()->price)->toEqual('250000.00')
        ->and($appointment->fresh()->unit_price)->toEqual('250000.00');
});

test('checkout jasa rias tetap menyimpan kebutuhan rias untuk jenis acara umum', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $date = Carbon::today()->addDays(7)->toDateString();
    addMakeupServiceForTest($this, $service, $date, '09:00', 1);

    $order = checkoutMakeupServiceForTest($this, $date, [
        'jenis_acara' => 'Pesta',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => false,
    ]);

    expect($order->butuh_rias)->toBeTrue();
});

test('slot jasa rias yang penuh menolak customer berikutnya', function (): void {
    $service = makeupServiceForTest([
        'price' => 250000,
        'service_slot_capacity' => 1,
    ]);
    $date = Carbon::today()->addDays(7)->toDateString();

    addMakeupServiceForTest($this, $service, $date, '11:00', 1);
    checkoutMakeupServiceForTest($this, $date);

    $this->post(route('cart.add', $service), [
        'service_date' => $date,
        'service_time' => '11:30',
        'service_people_count' => 1,
        'service_location_type' => 'salon',
    ])->assertSessionHasErrors('service_time');

    expect(Order::count())->toBe(1)
        ->and(ServiceAppointment::count())->toBe(1);
});

test('pembayaran berhasil mengonfirmasi appointment jasa rias', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $date = Carbon::today()->addDays(8)->toDateString();
    addMakeupServiceForTest($this, $service, $date, '13:00', 1);
    $order = checkoutMakeupServiceForTest($this, $date);

    $payment = $order->payments->first();
    $payment->update(['payment_status' => 'paid', 'paid_at' => now()]);
    app(PaymentStateService::class)->sync($payment->fresh());

    expect($order->fresh()->status)->toBe('confirmed')
        ->and($order->serviceAppointments->first()->fresh()->appointment_status)
        ->toBe('confirmed');
});

test('keranjang campuran menghitung barang per tiga hari dan jasa hanya sekali', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $variant = ItemVariant::query()
        ->where('is_active', true)
        ->where('available_stock', '>', 0)
        ->whereHas('item', fn ($query) => $query->where(
            'item_type',
            ItemOptions::TYPE_CLOTHING
        ))
        ->with('item')
        ->firstOrFail();

    $start = Carbon::today()->addDays(9);
    $quote = app(RentalPricingService::class)->cartQuote([
        [
            'item' => $variant->item,
            'variant' => $variant,
            'quantity' => 1,
        ],
        [
            'item' => $service,
            'variant' => null,
            'quantity' => 2,
            'is_service' => true,
        ],
    ], $start->toDateString(), $start->copy()->addDays(2)->toDateString());

    $expectedRental = (int) $variant->daily_price;
    $expectedService = 250000 * 2;

    expect($quote['rental_days'])->toBe(3)
        ->and($quote['rental_periods'])->toBe(1)
        ->and($quote['subtotal'])->toBe($expectedRental + $expectedService)
        ->and($quote['items'][1]['rental_days'])->toBeNull();
});

test('checkout keranjang campuran menampilkan kedua jenis jadwal secara utuh', function (): void {
    $service = makeupServiceForTest(['price' => 250000]);
    $variant = ItemVariant::query()
        ->where('is_active', true)
        ->where('available_stock', '>', 0)
        ->whereHas('item', fn ($query) => $query->where(
            'item_type',
            ItemOptions::TYPE_CLOTHING
        ))
        ->with('item')
        ->firstOrFail();
    $start = Carbon::today()->addDays(12);

    $this->post(route('cart.add', $variant->item), [
        'item_variant_id' => $variant->id,
        'quantity' => 1,
        'rental_start' => $start->toDateString(),
        'rental_end' => $start->copy()->addDays(2)->toDateString(),
    ])->assertRedirect(route('catalog.show', $variant->item));

    addMakeupServiceForTest(
        $this,
        $service,
        $start->copy()->addDay()->toDateString(),
        '10:00',
        1
    );

    $response = $this->get(route('checkout.cart.show'))
        ->assertOk()
        ->assertSee('Jadwal sewa barang:')
        ->assertSee('Jadwal jasa rias telah dipilih')
        ->assertSee('1 barang sewaan')
        ->assertSee('1 jasa rias')
        ->assertSee('Mulai sewa barang')
        ->assertSee('pukul 10:00 WIB')
        ->assertSee('name="payment_method"', false);

    expect(substr_count(
        $response->getContent(),
        'name="payment_method"'
    ))->toBe(1);

    $checkoutResponse = $this->post(route('checkout.cart.store'), [
        'checkout_token' => session('checkout_tokens.cart'),
        'fullname' => 'Customer Keranjang Campuran',
        'email' => 'campuran@example.com',
        'phone' => '081234567814',
        'address' => 'Alamat customer campuran',
        'event_location' => 'Gedung Acara Campuran',
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
        'quantity' => 1,
        'payment_method' => 'tunai',
        'event_date' => $start->copy()->addDay()->toDateString(),
        'rental_start' => $start->toDateString(),
        'rental_end' => $start->copy()->addDays(2)->toDateString(),
        'makeup_date' => $start->copy()->addDay()->toDateString(),
        'agree_terms' => 1,
        'notes' => 'Uji checkout campuran.',
    ]);

    $order = Order::query()->latest('id')->firstOrFail();
    $checkoutResponse->assertRedirect(
        route('checkout.success', $order->order_code)
    );
    $order->load(['orderItems', 'serviceAppointments', 'rentalBookings']);

    expect($order->orderItems)->toHaveCount(2)
        ->and((int) $order->subtotal)
        ->toBe((int) $variant->daily_price + 250000)
        ->and($order->rental_days)->toBe(3)
        ->and($order->serviceAppointments)->toHaveCount(1)
        ->and($order->rentalBookings->first()->rental_start->toDateString())
        ->toBe($start->toDateString());
});
