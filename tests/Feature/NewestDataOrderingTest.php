<?php

use App\Models\Bundle;
use App\Models\Category;
use App\Models\ContactSetting;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RecommendationRule;
use App\Models\RentalBooking;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

test('all main admin data lists show the newest row first', function (): void {
    $adminRole = Role::query()
        ->where('role_name', 'admin')
        ->firstOrFail();

    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);

    $futureTimestamp = now()
        ->addYears(10)
        ->startOfSecond();

    $markAsNewest = static function ($model) use ($futureTimestamp) {
        $model->forceFill([
            'created_at' => $futureTimestamp,
            'updated_at' => $futureTimestamp,
        ])->saveQuietly();

        return $model->fresh();
    };

    /*
     * Dua row per jenis data memakai created_at yang sama.
     * ID terbesar harus menjadi tie-breaker agar urutan stabil.
     */
    $markAsNewest(Category::query()->create([
        'cat_name' => 'Kategori Urutan Lama',
    ]));
    $newCategory = $markAsNewest(Category::query()->create([
        'cat_name' => 'Kategori Urutan Terbaru',
    ]));

    $markAsNewest(Role::query()->create([
        'role_name' => 'role_urutan_lama',
    ]));
    $newRole = $markAsNewest(Role::query()->create([
        'role_name' => 'role_urutan_terbaru',
    ]));

    $markAsNewest(User::factory()->create([
        'fullname' => 'A User Urutan Lama',
        'role_id' => $adminRole->id,
    ]));
    $newUser = $markAsNewest(User::factory()->create([
        'fullname' => 'Z User Urutan Terbaru',
        'role_id' => $adminRole->id,
    ]));

    $itemAttributes = [
        'category_id' => $newCategory->id,
        'item_type' => 'pakaian',
        'gender' => 'Tidak Ditentukan',
        'price' => 100000,
        'is_active' => true,
    ];

    $oldItem = $markAsNewest(Item::query()->create(array_merge(
        $itemAttributes,
        ['name' => 'A Item Urutan Lama']
    )));
    $newItem = $markAsNewest(Item::query()->create(array_merge(
        $itemAttributes,
        ['name' => 'Z Item Urutan Terbaru']
    )));

    $markAsNewest(ItemVariant::query()->create([
        'item_id' => $oldItem->id,
        'sku_code' => 'ORDERING-VARIANT-OLD',
        'size' => 'M',
        'stock' => 1,
        'available_stock' => 1,
        'daily_price' => 100000,
        'is_active' => true,
    ]));
    $newVariant = $markAsNewest(ItemVariant::query()->create([
        'item_id' => $newItem->id,
        'sku_code' => 'ORDERING-VARIANT-NEW',
        'size' => 'L',
        'stock' => 1,
        'available_stock' => 1,
        'daily_price' => 100000,
        'is_active' => true,
    ]));

    $bundleAttributes = [
        'package_category' => 'Lainnya',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => false,
        'budget_category' => 'Custom',
        'price' => 200000,
        'deposit' => 50000,
        'rental_duration_days' => 1,
        'is_custom' => false,
        'is_active' => true,
    ];

    $oldBundle = $markAsNewest(Bundle::query()->create(array_merge(
        $bundleAttributes,
        [
            'bundle_code' => 'ORDERING_BUNDLE_OLD',
            'bundle_name' => 'A Bundle Urutan Lama',
        ]
    )));
    $newBundle = $markAsNewest(Bundle::query()->create(array_merge(
        $bundleAttributes,
        [
            'bundle_code' => 'ORDERING_BUNDLE_NEW',
            'bundle_name' => 'Z Bundle Urutan Terbaru',
        ]
    )));

    $markAsNewest(RecommendationRule::query()->create([
        'rule_code' => 'ORDERING_RULE_OLD',
        'rule_name' => 'Rule Urutan Lama',
        'bundle_id' => $oldBundle->id,
        'jenis_acara' => 'Pesta',
        'priority' => 1,
        'is_active' => true,
    ]));
    $newRule = $markAsNewest(RecommendationRule::query()->create([
        'rule_code' => 'ORDERING_RULE_NEW',
        'rule_name' => 'Rule Urutan Terbaru',
        'bundle_id' => $newBundle->id,
        'jenis_acara' => 'Lainnya',
        'priority' => 999,
        'is_active' => false,
    ]));

    $markAsNewest(ContactSetting::query()->create([
        'admin_user_id' => $admin->id,
        'contact_name' => 'Kontak Urutan Lama',
        'whatsapp_number' => '628111111110',
        'is_active' => true,
    ]));
    $newContact = $markAsNewest(ContactSetting::query()->create([
        'admin_user_id' => $admin->id,
        'contact_name' => 'Kontak Urutan Terbaru',
        'whatsapp_number' => '628111111119',
        'is_active' => true,
    ]));

    $oldOrder = $markAsNewest(Order::query()->create([
        'order_code' => 'ORDERING-ORDER-OLD',
        'user_id' => $admin->id,
        'subtotal' => 100000,
        'grand_total' => 100000,
        'status' => 'pending',
    ]));
    $newOrder = $markAsNewest(Order::query()->create([
        'order_code' => 'ORDERING-ORDER-NEW',
        'user_id' => $admin->id,
        'subtotal' => 100000,
        'grand_total' => 100000,
        'status' => 'pending',
    ]));

    $markAsNewest(RentalBooking::query()->create([
        'order_id' => $oldOrder->id,
        'booking_code' => 'ORDERING-BOOKING-OLD',
        'booking_status' => 'pending',
    ]));
    $newBooking = $markAsNewest(RentalBooking::query()->create([
        'order_id' => $newOrder->id,
        'booking_code' => 'ORDERING-BOOKING-NEW',
        'booking_status' => 'pending',
    ]));

    $markAsNewest(Payment::query()->create([
        'order_id' => $oldOrder->id,
        'payment_code' => 'ORDERING-PAYMENT-OLD',
        'method' => 'tunai',
        'amount' => 100000,
        'payment_status' => 'pending',
    ]));
    $newPayment = $markAsNewest(Payment::query()->create([
        'order_id' => $newOrder->id,
        'payment_code' => 'ORDERING-PAYMENT-NEW',
        'method' => 'tunai',
        'amount' => 100000,
        'payment_status' => 'pending',
    ]));

    $cases = [
        [route('categories.index'), 'categories', $newCategory],
        [route('roles.index'), 'roles', $newRole],
        [route('users.index'), 'users', $newUser],
        [route('items.index'), 'items', $newItem],
        [route('item-variants.index'), 'variants', $newVariant],
        [route('bundles.index'), 'bundles', $newBundle],
        [route('recommendation-rules.index'), 'rules', $newRule],
        [route('contact-settings.index'), 'contacts', $newContact],
        [route('orders.index'), 'orders', $newOrder],
        [route('rental-bookings.index'), 'bookings', $newBooking],
        [route('payments.index'), 'payments', $newPayment],
    ];

    foreach ($cases as [$url, $viewKey, $expected]) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertViewHas(
                $viewKey,
                static fn ($rows): bool => (int) $rows->first()?->id
                    === (int) $expected->id
            );
    }

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas(
            'recentOrders',
            static fn ($orders): bool => (int) $orders->first()?->id
                === (int) $newOrder->id
        );
});

test('customer catalog pages use newest first unless a sort is selected', function (): void {
    $category = Category::query()->firstOrFail();
    $admin = User::query()
        ->whereHas('role', fn ($query) => $query->where('role_name', 'admin'))
        ->firstOrFail();

    $futureTimestamp = now()
        ->addYears(10)
        ->startOfSecond();

    $markAsNewest = static function ($model) use ($futureTimestamp) {
        $model->forceFill([
            'created_at' => $futureTimestamp,
            'updated_at' => $futureTimestamp,
        ])->saveQuietly();

        return $model->fresh();
    };

    $baseItem = [
        'category_id' => $category->id,
        'gender' => 'Tidak Ditentukan',
        'price' => 100000,
        'is_active' => true,
    ];

    $markAsNewest(Item::query()->create(array_merge($baseItem, [
        'name' => 'A Pakaian Urutan Lama',
        'item_type' => 'pakaian',
    ])));
    $newClothing = $markAsNewest(Item::query()->create(array_merge(
        $baseItem,
        [
            'name' => 'Z Pakaian Urutan Terbaru',
            'item_type' => 'pakaian',
        ]
    )));

    $markAsNewest(Item::query()->create(array_merge($baseItem, [
        'name' => 'A Aksesoris Urutan Lama',
        'item_type' => 'aksesoris',
    ])));
    $newAccessory = $markAsNewest(Item::query()->create(array_merge(
        $baseItem,
        [
            'name' => 'Z Aksesoris Urutan Terbaru',
            'item_type' => 'aksesoris',
        ]
    )));

    $oldService = $markAsNewest(Item::query()->create(array_merge(
        $baseItem,
        [
            'name' => 'A Jasa Rias Urutan Lama',
            'item_type' => 'jasa_rias',
        ]
    )));
    $newService = $markAsNewest(Item::query()->create(array_merge(
        $baseItem,
        [
            'name' => 'Z Jasa Rias Urutan Terbaru',
            'item_type' => 'jasa_rias',
        ]
    )));

    $bundleAttributes = [
        'package_category' => 'Lainnya',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => false,
        'budget_category' => 'Custom',
        'price' => 200000,
        'deposit' => 50000,
        'rental_duration_days' => 1,
        'is_custom' => false,
        'is_active' => true,
    ];

    $markAsNewest(Bundle::query()->create(array_merge($bundleAttributes, [
        'bundle_code' => 'CUSTOMER_BUNDLE_OLD',
        'bundle_name' => 'Bundle Customer Lama',
    ])));
    $newBundle = $markAsNewest(Bundle::query()->create(array_merge(
        $bundleAttributes,
        [
            'bundle_code' => 'CUSTOMER_BUNDLE_NEW',
            'bundle_name' => 'Bundle Customer Terbaru',
        ]
    )));

    $markAsNewest(ContactSetting::query()->create([
        'admin_user_id' => $admin->id,
        'contact_name' => 'Kontak Customer Lama',
        'whatsapp_number' => '628122222220',
        'is_active' => true,
    ]));
    $newContact = $markAsNewest(ContactSetting::query()->create([
        'admin_user_id' => $admin->id,
        'contact_name' => 'Kontak Customer Terbaru',
        'whatsapp_number' => '628122222229',
        'is_active' => true,
    ]));

    $this->get(route('home'))
        ->assertOk()
        ->assertViewHas(
            'featuredItems',
            static fn ($items): bool => (int) $items->first()?->id
                === (int) $newClothing->id
        )
        ->assertViewHas(
            'featuredBundles',
            static fn ($bundles): bool => (int) $bundles->first()?->id
                === (int) $newBundle->id
        )
        ->assertViewHas(
            'contact',
            static fn ($contact): bool => (int) $contact?->id
                === (int) $newContact->id
        );

    $this->get(route('catalog'))
        ->assertOk()
        ->assertViewHas(
            'items',
            static fn ($items): bool => (int) $items->first()?->id
                === (int) $newClothing->id
        );

    $this->get(route('accessories.index'))
        ->assertOk()
        ->assertViewHas(
            'items',
            static fn ($items): bool => (int) $items->first()?->id
                === (int) $newAccessory->id
        );

    $this->get(route('rias.index'))
        ->assertOk()
        ->assertSee('Terbaru')
        ->assertViewHas(
            'items',
            static fn ($items): bool => (int) $items->first()?->id
                === (int) $newService->id
        );

    $this->get(route('rias.index', ['sort' => 'name_asc']))
        ->assertOk()
        ->assertViewHas('items', function ($items) use (
            $oldService,
            $newService
        ): bool {
            $ids = $items->getCollection()
                ->pluck('id')
                ->values();

            return $ids->search($oldService->id)
                < $ids->search($newService->id);
        });
});
