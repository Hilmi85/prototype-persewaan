<?php

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RecommendationRule;
use App\Models\RentalBooking;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

test('admin tables support database filters and selectable page sizes', function (): void {
    $adminRole = Role::query()
        ->where('role_name', 'admin')
        ->firstOrFail();

    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);

    $category = Category::query()->create([
        'cat_name' => 'FILTER-TARGET-CATEGORY',
        'description' => 'Kategori khusus pengujian filter.',
    ]);

    $customerRole = Role::query()
        ->where('role_name', 'customer')
        ->firstOrFail();

    $customer = User::factory()->create([
        'username' => 'filter-target-user',
        'fullname' => 'FILTER TARGET USER',
        'role_id' => $customerRole->id,
    ]);

    $item = Item::query()->create([
        'name' => 'FILTER-TARGET-ITEM',
        'description' => 'Item khusus pengujian filter.',
        'price' => 150000,
        'category_id' => $category->id,
        'item_type' => 'pakaian',
        'adat_category' => 'Karnaval',
        'gender' => 'Tidak Ditentukan',
        'is_active' => true,
    ]);

    $variant = ItemVariant::query()->create([
        'item_id' => $item->id,
        'sku_code' => 'FILTER-TARGET-VARIANT',
        'size' => 'XL',
        'color' => 'Emas',
        'stock' => 1,
        'available_stock' => 0,
        'daily_price' => 150000,
        'is_active' => true,
    ]);

    $bundle = Bundle::query()->create([
        'bundle_code' => 'FILTER_TARGET_BUNDLE',
        'bundle_name' => 'FILTER TARGET BUNDLE',
        'description' => 'Bundle khusus pengujian filter.',
        'package_category' => 'Lainnya',
        'gender' => 'Tidak Ditentukan',
        'butuh_rias' => false,
        'budget_category' => 'Custom',
        'price' => 250000,
        'deposit' => 50000,
        'rental_duration_days' => 1,
        'is_custom' => false,
        'is_active' => false,
    ]);

    $rule = RecommendationRule::query()->create([
        'rule_code' => 'FILTER_TARGET_RULE',
        'rule_name' => 'FILTER TARGET RULE',
        'bundle_id' => $bundle->id,
        'jenis_acara' => 'Pesta',
        'priority' => 999,
        'is_active' => false,
    ]);

    $order = Order::query()->create([
        'order_code' => 'FILTER-TARGET-ORDER',
        'user_id' => $customer->id,
        'subtotal' => 250000,
        'grand_total' => 250000,
        'status' => 'pending',
    ]);

    $booking = RentalBooking::query()->create([
        'order_id' => $order->id,
        'booking_code' => 'FILTER-TARGET-BOOKING',
        'booking_status' => 'pending',
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'payment_code' => 'FILTER-TARGET-PAYMENT',
        'method' => 'tunai',
        'amount' => 250000,
        'payment_status' => 'pending',
    ]);

    $movement = StockMovement::query()->create([
        'item_variant_id' => $variant->id,
        'user_id' => $admin->id,
        'movement_type' => 'set_available',
        'quantity' => -1,
        'stock_before' => 1,
        'stock_after' => 1,
        'available_before' => 1,
        'available_after' => 0,
        'notes' => 'FILTER-TARGET-MOVEMENT',
    ]);

    $cases = [
        [
            route('categories.index', [
                'search' => 'FILTER-TARGET-CATEGORY',
                'per_page' => 25,
            ]),
            'categories',
            $category,
        ],
        [
            route('users.index', [
                'search' => 'FILTER TARGET USER',
                'role_id' => $customerRole->id,
                'per_page' => 25,
            ]),
            'users',
            $customer,
        ],
        [
            route('items.index', [
                'search' => 'FILTER-TARGET-ITEM',
                'category_id' => $category->id,
                'item_type' => 'pakaian',
                'is_active' => '1',
                'per_page' => 25,
            ]),
            'items',
            $item,
        ],
        [
            route('item-variants.index', [
                'search' => 'FILTER-TARGET-VARIANT',
                'stock_status' => 'empty',
                'is_active' => '1',
                'per_page' => 25,
            ]),
            'variants',
            $variant,
        ],
        [
            route('bundles.index', [
                'search' => 'FILTER_TARGET_BUNDLE',
                'is_active' => '0',
                'is_custom' => '0',
                'per_page' => 25,
            ]),
            'bundles',
            $bundle,
        ],
        [
            route('recommendation-rules.index', [
                'search' => 'FILTER_TARGET_RULE',
                'is_active' => '0',
                'bundle_id' => $bundle->id,
                'per_page' => 25,
            ]),
            'rules',
            $rule,
        ],
        [
            route('orders.index', [
                'search' => 'FILTER-TARGET-ORDER',
                'order_status' => 'pending',
                'per_page' => 25,
            ]),
            'orders',
            $order,
        ],
        [
            route('rental-bookings.index', [
                'search' => 'FILTER-TARGET-BOOKING',
                'booking_status' => 'pending',
                'per_page' => 25,
            ]),
            'bookings',
            $booking,
        ],
        [
            route('payments.index', [
                'search' => 'FILTER-TARGET-PAYMENT',
                'method' => 'tunai',
                'payment_status' => 'pending',
                'per_page' => 25,
            ]),
            'payments',
            $payment,
        ],
        [
            route('item-variants.stockHistory', [
                'search' => 'FILTER-TARGET-MOVEMENT',
                'movement_type' => 'set_available',
                'per_page' => 25,
            ]),
            'movements',
            $movement,
        ],
    ];

    foreach ($cases as [$url, $viewKey, $expected]) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertViewHas(
                $viewKey,
                static fn ($paginator): bool => $paginator->perPage() === 25
                    && $paginator->total() === 1
                    && (int) $paginator->first()?->id
                        === (int) $expected->id
            );
    }
});

test('admin table page size is limited to the supported options', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::query()
            ->where('role_name', 'admin')
            ->value('id'),
    ]);

    foreach (range(1, 12) as $index) {
        Category::query()->create([
            'cat_name' => "LIMIT-FILTER-{$index}",
        ]);
    }

    $this->actingAs($admin)
        ->get(route('categories.index', [
            'search' => 'LIMIT-FILTER',
            'per_page' => 999,
        ]))
        ->assertOk()
        ->assertViewHas(
            'categories',
            static fn ($categories): bool => $categories->perPage() === 10
                && $categories->count() === 10
                && $categories->total() === 12
        );
});

test('admin table filter toolbar shows active state and a helpful empty result', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::query()
            ->where('role_name', 'admin')
            ->value('id'),
    ]);

    $this->actingAs($admin)
        ->get(route('categories.index', [
            'search' => 'FILTER-YANG-TIDAK-ADA',
        ]))
        ->assertOk()
        ->assertSee('1 filter aktif')
        ->assertSee('Data tidak ditemukan')
        ->assertSee('Reset filter')
        ->assertSee('categories-filters', false);
});
