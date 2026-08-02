<?php

use App\Models\Bundle;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\RecommendationHistory;
use App\Models\RecommendationRule;
use App\Models\Role;
use App\Models\User;
use App\Services\RuleBasedRecommendationService;
use App\Support\ItemOptions;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

function recommendationInput(array $overrides = []): array
{
    return array_merge([
        'jenis_acara' => 'Lainnya',
        'kategori_adat' => 'Tidak Ada',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => false,
        'budget' => 'Menengah',
    ], $overrides);
}

function evaluateRecommendation(array $overrides = []): array
{
    return app(RuleBasedRecommendationService::class)
        ->evaluateRecommendation(recommendationInput($overrides));
}

test('specific wedding rule wins over low budget', function (): void {
    $result = evaluateRecommendation([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'butuh_rias' => true,
        'budget' => 'Rendah',
    ]);

    expect($result['matchedRule'])->toBe('WEDDING_JAVA_MAKEUP')
        ->and($result['recommendedPackageName'])->toBe('Paket Pengantin Jawa Lengkap');
});

test('graduation women makeup returns graduation package', function (): void {
    $result = evaluateRecommendation([
        'jenis_acara' => 'Wisuda',
        'gender' => 'Perempuan',
        'butuh_rias' => true,
        'budget' => 'Menengah',
    ]);

    expect($result['matchedRule'])->toBe('GRADUATION_WOMEN_MAKEUP')
        ->and($result['recommendedPackageName'])->toBe('Paket Wisuda Putri');
});

test('low budget returns economy package', function (): void {
    $result = evaluateRecommendation([
        'jenis_acara' => 'Pesta',
        'butuh_rias' => false,
        'budget' => 'Rendah',
    ]);

    expect($result['matchedRule'])->toBe('LOW_BUDGET')
        ->and($result['recommendedPackageName'])->toBe('Paket Hemat');
});

test('medium budget without specific rule falls back to custom', function (): void {
    $result = evaluateRecommendation();

    expect($result['matchedRule'])->toBe('DEFAULT_CUSTOM')
        ->and($result['recommendedPackageName'])->toBe('Paket Custom')
        ->and($result['status'])->toBe('custom_fallback');
});

test('legacy casing whitespace and yes string are normalized', function (): void {
    $result = evaluateRecommendation([
        'jenis_acara' => ' pernikahan ',
        'kategori_adat' => 'JAWA',
        'butuh_rias' => 'ya',
        'budget' => 'rendah',
    ]);

    expect($result['recommendedPackageName'])->toBe('Paket Pengantin Jawa Lengkap')
        ->and($result['criteria']['jenis_acara'])->toBe('Pernikahan')
        ->and($result['criteria']['kategori_adat'])->toBe('Jawa')
        ->and($result['criteria']['butuh_rias'])->toBeTrue();
});

test('inactive recommended package safely falls back to custom', function (): void {
    Bundle::where('bundle_code', 'WEDDING_JAVA_COMPLETE')->update(['is_active' => false]);

    $result = evaluateRecommendation([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'butuh_rias' => true,
        'budget' => 'Tinggi',
    ]);

    expect($result['recommendedPackageName'])->toBe('Paket Custom')
        ->and($result['status'])->toBe('custom_fallback');
});

test('recommendation endpoint returns package database id and stores history', function (): void {
    $response = $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'butuh_rias' => true,
        'budget' => 'Rendah',
    ]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.matchedRule', 'WEDDING_JAVA_MAKEUP')
        ->assertJsonPath('data.recommendedPackageName', 'Paket Pengantin Jawa Lengkap');

    $this->assertDatabaseHas('recommendation_histories', [
        'matched_rule' => 'WEDDING_JAVA_MAKEUP',
        'status' => 'recommended',
    ]);
});

test('invalid recommendation fields are rejected and seeders stay idempotent', function (): void {
    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Acara Tidak Dikenal',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['jenis_acara']);

    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'butuh_rias' => 'mungkin',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['butuh_rias']);

    $this->seed(DatabaseSeeder::class);

    expect(Bundle::whereIn('bundle_code', [
        'WEDDING_JAVA_COMPLETE',
        'GRADUATION_WOMEN',
        'ECONOMY_PACKAGE',
        'CUSTOM_PACKAGE',
    ])->count())->toBe(4);
});

test('customer recommendation form always displays exactly five required rule inputs', function (): void {
    $response = $this->get(route('recommendation.index'));

    $response->assertOk()
        ->assertSeeInOrder([
            'id="jenis_acara"',
            'id="kategoriAdatGroup"',
            'id="kategori_adat"',
        ], false);

    foreach (config('rental.jenis_acara') as $option) {
        $response->assertSee('value="'.$option.'"', false);
    }

    foreach (config('rental.kategori_adat') as $option) {
        $response->assertSee('value="'.$option.'"', false);
    }

    foreach (config('rental.gender') as $option) {
        $response->assertSee('value="'.$option.'"', false);
    }

    foreach (config('rental.budget') as $option) {
        $response->assertSee('value="'.$option.'"', false);
    }

    $response
        ->assertSee('id="genderGroup"', false)
        ->assertSee('id="butuhRiasGroup"', false)
        ->assertSee('name="budget"', false)
        ->assertDontSee('name="tanggal_mulai_sewa"', false)
        ->assertDontSee('name="tanggal_selesai_sewa"', false)
        ->assertDontSee('name="jumlah"', false)
        ->assertDontSee('name="lokasi_acara"', false)
        ->assertDontSee('name="catatan_customer"', false);

    $html = $response->getContent();

    foreach ([
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
    ] as $field) {
        expect(preg_match(
            '/<select(?=[^>]*\bid="'.preg_quote($field, '/').'")(?=[^>]*\brequired\b)[^>]*>/s',
            $html
        ))->toBe(1)
            ->and(preg_match(
                '/<select(?=[^>]*\bid="'.preg_quote($field, '/').'")[^>]*\bdisabled\b[^>]*>/s',
                $html
            ))->toBe(0);
    }

    expect($html)
        ->not->toContain('syncConditionalFields')
        ->not->toContain("classList.toggle('d-none'");

    expect(config('rental.kategori_adat_relevant_for'))->toBe(['Pernikahan'])
        ->and(config('rental.gender_relevant_for'))->toBe(['Wisuda'])
        ->and(config('rental.butuh_rias_relevant_for'))
        ->toBe(['Pernikahan', 'Wisuda']);
});

test('recommendation endpoint stores only the five synchronized rule inputs', function (): void {
    $response = $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => ' pernikahan ',
        'kategori_adat' => 'JAWA',
        'gender' => 'Perempuan',
        'butuh_rias' => 'ya',
        'budget' => 'rendah',
        'tanggal_mulai_sewa' => Carbon::tomorrow()->toDateString(),
        'tanggal_selesai_sewa' => Carbon::tomorrow()->addDay()->toDateString(),
        'jumlah' => 99,
        'lokasi_acara' => 'Data yang tidak boleh masuk rekomendasi',
        'catatan_customer' => 'Data checkout',
    ]));

    $response->assertOk()
        ->assertJsonCount(5, 'data.normalizedInput')
        ->assertJsonMissingPath('data.normalizedInput.tanggalMulaiSewa')
        ->assertJsonMissingPath('data.normalizedInput.jumlah')
        ->assertJsonPath('data.normalizedInput.jenisAcara', 'Pernikahan')
        ->assertJsonPath('data.normalizedInput.kategoriAdat', 'Jawa')
        ->assertJsonPath('data.normalizedInput.gender', 'Perempuan')
        ->assertJsonPath('data.normalizedInput.butuhRias', true)
        ->assertJsonPath('data.normalizedInput.budget', 'Rendah');

    $history = RecommendationHistory::latest('id')->firstOrFail();

    expect($history->input_normalized)->toHaveCount(5)
        ->and($history->rental_start)->toBeNull()
        ->and($history->rental_end)->toBeNull()
        ->and($history->event_location)->toBeNull()
        ->and($history->customer_notes)->toBeNull();
});

test('all five customer fields are required while rules only use relevant conditions', function (): void {
    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => null,
        'butuh_rias' => true,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['kategori_adat']);

    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'butuh_rias' => null,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['butuh_rias']);

    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Wisuda',
        'gender' => null,
        'butuh_rias' => null,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['gender', 'butuh_rias']);

    $this->postJson('/rekomendasi', recommendationInput([
        'jenis_acara' => 'Pesta',
        'kategori_adat' => null,
        'gender' => null,
        'butuh_rias' => null,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors([
            'kategori_adat',
            'gender',
            'butuh_rias',
        ]);

    $result = evaluateRecommendation([
        'jenis_acara' => ' pesta ',
        'kategori_adat' => 'JAWA',
        'gender' => 'Perempuan',
        'butuh_rias' => true,
        'budget' => 'Rendah',
    ]);

    expect($result['criteria']['kategori_adat'])->toBe('Jawa')
        ->and($result['criteria']['gender'])->toBe('Perempuan')
        ->and($result['criteria']['butuh_rias'])->toBeTrue()
        ->and($result['recommendedPackageName'])->toBe('Paket Hemat');
});

test('admin package and rule forms normalize irrelevant adat with the same contract', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $item = Item::query()->where('is_active', true)->firstOrFail();

    $ruleFormResponse = $this->actingAs($admin)
        ->get(route('recommendation-rules.create'))
        ->assertOk()
        ->assertSee('id="ruleKategoriAdatGroup"', false);

    $bundleFormResponse = $this->actingAs($admin)
        ->get(route('bundles.create'))
        ->assertOk()
        ->assertSee('id="bundle_jenis_acara"', false);

    foreach ([
        ...config('rental.jenis_acara'),
        ...config('rental.kategori_adat'),
        ...config('rental.gender'),
        ...config('rental.budget'),
    ] as $option) {
        $ruleFormResponse->assertSee('value="'.$option.'"', false);
        $bundleFormResponse->assertSee('value="'.$option.'"', false);
    }

    $this->actingAs($admin)->post(route('bundles.store'), [
        'bundle_code' => 'PARTY_TEST_PACKAGE',
        'bundle_name' => 'Paket Pesta Test',
        'description' => 'Paket untuk menguji kontrak form admin.',
        'package_category' => 'Pesta',
        'jenis_acara' => ' pesta ',
        'kategori_adat' => 'JAWA',
        'gender' => 'Perempuan',
        'butuh_rias' => true,
        'budget_category' => 'Menengah',
        'price' => 100000,
        'deposit' => 0,
        'rental_duration_days' => 1,
        'terms_conditions' => null,
        'is_custom' => false,
        'is_active' => true,
        'bundle_items' => [$item->id],
        'item_quantities' => [$item->id => 1],
        'item_required' => [$item->id => 1],
    ])->assertRedirect(route('bundles.index'));

    $bundle = Bundle::where('bundle_code', 'PARTY_TEST_PACKAGE')->firstOrFail();
    expect($bundle->kategori_adat)->toBe('Tidak Ada')
        ->and($bundle->gender)->toBe('Tidak Ditentukan')
        ->and($bundle->butuh_rias)->toBeFalse();

    $this->actingAs($admin)->post(route('recommendation-rules.store'), [
        'rule_code' => 'PARTY_TEST_RULE',
        'rule_name' => 'Rule Pesta Test',
        'bundle_id' => $bundle->id,
        'jenis_acara' => ' pesta ',
        'kategori_adat' => 'JAWA',
        'gender' => 'Perempuan',
        'butuh_rias' => true,
        'budget' => null,
        'priority' => 50,
        'is_active' => true,
        'notes' => null,
    ])->assertRedirect(route('recommendation-rules.index'));

    $rule = RecommendationRule::where('rule_code', 'PARTY_TEST_RULE')
        ->firstOrFail();

    expect($rule->kategori_adat)->toBeNull()
        ->and($rule->gender)->toBeNull()
        ->and($rule->butuh_rias)->toBeNull();
});

test('customer role cannot access admin endpoints', function (): void {
    $customer = User::factory()->create([
        'role_id' => Role::where('role_name', 'customer')->value('id'),
    ]);

    $this->actingAs($customer)
        ->get(route('bundles.index'))
        ->assertForbidden();
});

function bundleCheckoutPayload(string $token, Bundle $bundle, array $overrides = []): array
{
    $variantSelections = [];
    foreach ($bundle->bundleItems as $bundleItem) {
        if (! ItemOptions::isService($bundleItem->item->item_type)) {
            $variantSelections[$bundleItem->item_id] = $bundleItem->item
                ->itemVariants()
                ->where('is_active', true)
                ->value('id');
        }
    }

    $start = Carbon::tomorrow();

    return array_merge([
        'checkout_token' => $token,
        'fullname' => 'Customer Test',
        'email' => 'checkout@example.com',
        'phone' => '081200000001',
        'address' => 'Jombang',
        'event_location' => 'Jombang',
        'jenis_acara' => 'Pernikahan',
        'kategori_adat' => 'Jawa',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => true,
        'budget' => 'Rendah',
        'quantity' => 1,
        'payment_method' => 'tunai',
        'event_date' => $start->toDateString(),
        'rental_start' => $start->toDateString(),
        'rental_end' => $start->addDay()->toDateString(),
        'makeup_date' => null,
        'service_date' => $start->copy()->subDay()->toDateString(),
        'service_time' => '08:00',
        'service_people_count' => 1,
        'service_location_type' => 'salon',
        'service_location_address' => null,
        'agree_terms' => 1,
        'notes' => 'Test checkout',
        'bundle_variants' => $variantSelections,
        'price' => 1,
        'subtotal' => 1,
        'grand_total' => 1,
    ], $overrides);
}

test('checkout ignores forged frontend price and preserves price snapshot', function (): void {
    $bundle = Bundle::where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->with('bundleItems.item.itemVariants')
        ->firstOrFail();
    $originalPrice = (int) $bundle->price;
    $deposit = (int) $bundle->deposit;

    $this->get(route('checkout.bundle.show', $bundle));
    $token = session('checkout_tokens.bundle.'.$bundle->id);
    $response = $this->post(
        route('checkout.bundle.store', $bundle),
        bundleCheckoutPayload($token, $bundle)
    );

    $order = Order::with('orderBundles')->firstOrFail();
    $response->assertRedirect(route('checkout.success', $order->order_code));
    expect((int) $order->subtotal)->toBe($originalPrice * 2)
        ->and((int) $order->deposit_total)->toBe($deposit)
        ->and((int) $order->grand_total)->toBe(($originalPrice * 2) + $deposit)
        ->and((int) $order->payments()->first()->amount)->toBe((int) $order->grand_total)
        ->and((int) $order->orderBundles->first()->price)->toBe($originalPrice);

    $bundle->update(['price' => $originalPrice + 500000]);
    expect((int) $order->fresh()->orderBundles()->first()->price)->toBe($originalPrice);
});

test('last stock can only be reserved by one checkout for overlapping dates', function (): void {
    $bundle = Bundle::where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->with('bundleItems.item.itemVariants')
        ->firstOrFail();
    ItemVariant::whereIn(
        'item_id',
        $bundle->bundleItems->pluck('item_id')
    )->update(['stock' => 1, 'available_stock' => 1]);
    $bundle->load('bundleItems.item.itemVariants');

    $this->get(route('checkout.bundle.show', $bundle));
    $tokenOne = session('checkout_tokens.bundle.'.$bundle->id);
    $this->post(
        route('checkout.bundle.store', $bundle),
        bundleCheckoutPayload($tokenOne, $bundle)
    )->assertRedirect();

    $this->get(route('checkout.bundle.show', $bundle));
    $tokenTwo = session('checkout_tokens.bundle.'.$bundle->id);
    $this->post(
        route('checkout.bundle.store', $bundle),
        bundleCheckoutPayload($tokenTwo, $bundle, [
            'email' => 'second@example.com',
            'phone' => '081200000002',
        ])
    )->assertSessionHasErrors();

    expect(Order::count())->toBe(1);
});

test('duplicate payment callback is idempotent and does not duplicate state changes', function (): void {
    $bundle = Bundle::where('bundle_code', 'WEDDING_JAVA_COMPLETE')
        ->with('bundleItems.item.itemVariants')
        ->firstOrFail();
    $this->get(route('checkout.bundle.show', $bundle));
    $token = session('checkout_tokens.bundle.'.$bundle->id);
    $this->post(
        route('checkout.bundle.store', $bundle),
        bundleCheckoutPayload($token, $bundle)
    );

    $order = Order::firstOrFail();
    $payment = Payment::firstOrFail();
    $payment->update(['method' => 'qris', 'gateway_ref' => 'midtrans_snap']);
    config(['midtrans.server_key' => 'server-test-key']);

    $payload = [
        'order_id' => $order->order_code,
        'status_code' => '200',
        'gross_amount' => number_format((float) $order->grand_total, 2, '.', ''),
        'transaction_status' => 'settlement',
        'transaction_id' => 'midtrans-transaction-1',
        'payment_type' => 'qris',
    ];
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id']
            .$payload['status_code']
            .$payload['gross_amount']
            .config('midtrans.server_key')
    );

    $this->postJson(route('midtrans.notification'), $payload)
        ->assertOk()
        ->assertJsonPath('duplicate', false);
    $this->postJson(route('midtrans.notification'), $payload)
        ->assertOk()
        ->assertJsonPath('duplicate', true);

    expect(PaymentEvent::count())->toBe(1)
        ->and($payment->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->status)->toBe('confirmed')
        ->and($order->rentalBookings()->first()->booking_status)->toBe('scheduled');

    $invalidPayload = array_merge($payload, ['signature_key' => 'invalid']);
    $this->postJson(route('midtrans.notification'), $invalidPayload)
        ->assertForbidden();
    expect(PaymentEvent::count())->toBe(1);
});
