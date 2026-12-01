<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->admin = User::factory()->create([
        'role_id' => Role::query()
            ->where('role_name', 'admin')
            ->value('id'),
    ]);
});

test('admin can change an item between active and inactive with a clear explanation', function (): void {
    $item = Item::query()->create([
        'name' => 'ITEM-STATUS-ADMIN-TEST',
        'description' => 'Item untuk menguji status admin.',
        'price' => 125000,
        'category_id' => Category::query()->value('id'),
        'item_type' => 'pakaian',
        'is_active' => true,
    ]);

    $activeUrl = route('items.index', ['is_active' => '1']);

    $this->actingAs($this->admin)
        ->from($activeUrl)
        ->post(route('items.updateStatus', $item))
        ->assertRedirect($activeUrl)
        ->assertSessionHas(
            'success',
            'Item berhasil dinonaktifkan dan tidak ditampilkan kepada pelanggan.'
        );

    expect($item->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Item Aktif')
        ->assertSee('Item Tidak Aktif')
        ->assertViewHas(
            'inactiveItems',
            static fn (int $count): bool => $count >= 1
        );

    $inactiveUrl = route('items.index', [
        'search' => 'ITEM-STATUS-ADMIN-TEST',
        'is_active' => '0',
    ]);

    $this->actingAs($this->admin)
        ->get($inactiveUrl)
        ->assertOk()
        ->assertSee('Tidak Aktif')
        ->assertSee('Disembunyikan dari pelanggan.');

    $this->actingAs($this->admin)
        ->from($inactiveUrl)
        ->post(route('items.updateStatus', $item))
        ->assertRedirect($inactiveUrl)
        ->assertSessionHas(
            'success',
            'Item berhasil diaktifkan dan dapat ditampilkan kepada pelanggan.'
        );

    expect($item->fresh()->is_active)->toBeTrue();
});

test('variant table keeps status in the correct column and explains inactive data', function (): void {
    $item = Item::query()->create([
        'name' => 'ITEM-VARIANT-STATUS-TEST',
        'price' => 150000,
        'category_id' => Category::query()->value('id'),
        'item_type' => 'pakaian',
        'is_active' => true,
    ]);

    ItemVariant::query()->create([
        'item_id' => $item->id,
        'sku_code' => 'SKU-STATUS-COLUMN-TEST',
        'size' => 'L',
        'color' => 'Hitam',
        'stock' => 2,
        'available_stock' => 2,
        'daily_price' => 150000,
        'is_active' => false,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('item-variants.index', [
            'search' => 'SKU-STATUS-COLUMN-TEST',
            'is_active' => '0',
        ]))
        ->assertOk()
        ->assertSee('Tidak Aktif')
        ->assertSee('Tidak dapat dipilih pelanggan.');

    $document = new DOMDocument();
    @$document->loadHTML($response->getContent());

    $xpath = new DOMXPath($document);
    $cells = $xpath->query(
        "//table//tr[td[contains(normalize-space(.), 'SKU-STATUS-COLUMN-TEST')]]/td"
    );

    expect($cells)->not->toBeFalse()
        ->and($cells->length)->toBe(7);
});
