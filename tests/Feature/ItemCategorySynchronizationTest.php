<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\Role;
use App\Models\User;
use App\Support\ItemOptions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

test('item type contract is general and remains compatible with legacy values', function (): void {
    expect(ItemOptions::types())->toBe([
        'pakaian' => 'Pakaian',
        'aksesoris' => 'Aksesoris',
        'jasa_rias' => 'Jasa Rias',
    ])
        ->and(ItemOptions::canonicalType('baju_adat'))->toBe('pakaian')
        ->and(ItemOptions::canonicalType('Pakaian Karnaval'))->toBe('pakaian')
        ->and(ItemOptions::canonicalType('jasa rias'))->toBe('jasa_rias')
        ->and(ItemOptions::isClothing('baju_adat'))->toBeTrue()
        ->and(ItemOptions::isService('jasa_rias'))->toBeTrue()
        ->and(Schema::getColumnType('items', 'item_type'))->toBe('varchar');
});

test('admin create and edit item forms use the same flexible options', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $item = Item::query()->where('item_type', 'pakaian')->firstOrFail();

    $createResponse = $this->actingAs($admin)
        ->get(route('items.create'))
        ->assertOk()
        ->assertSee('Pakaian Karnaval', false)
        ->assertSee('list="itemThemeOptions"', false);

    $editResponse = $this->actingAs($admin)
        ->get(route('items.edit', $item))
        ->assertOk()
        ->assertSee('list="itemThemeOptions"', false);

    foreach (ItemOptions::types() as $value => $label) {
        $option = 'value="'.$value.'"';

        $createResponse
            ->assertSee($option, false)
            ->assertSee($label);
        $editResponse
            ->assertSee($option, false)
            ->assertSee($label);
    }
});

test('admin service settings are stored and immediately used by customer form', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $category = Category::query()
        ->where('cat_name', 'like', '%Rias%')
        ->firstOrFail();

    $this->actingAs($admin)
        ->get(route('items.create'))
        ->assertOk()
        ->assertSee('Pengaturan Jadwal Jasa Rias')
        ->assertSee('name="service_pricing_type"', false)
        ->assertSee('name="service_duration_minutes"', false)
        ->assertSee('name="service_slot_capacity"', false);

    $this->actingAs($admin)
        ->post(route('items.store'), [
            'name' => 'Rias Editorial Test',
            'description' => 'Layanan uji sinkronisasi admin dan customer.',
            'price' => 650000,
            'service_pricing_type' => 'per_session',
            'service_duration_minutes' => 150,
            'service_slot_capacity' => 4,
            'category_id' => $category->id,
            'item_type' => 'jasa_rias',
            'gender' => 'Tidak Ditentukan',
            'is_active' => true,
        ])
        ->assertRedirect(route('items.index'));

    $service = Item::query()
        ->where('name', 'Rias Editorial Test')
        ->firstOrFail();

    expect($service->service_pricing_type)->toBe('per_session')
        ->and($service->service_duration_minutes)->toBe(150)
        ->and($service->service_slot_capacity)->toBe(4);

    $this->get(route('rias.index'))
        ->assertOk()
        ->assertSee('Rias Editorial Test')
        ->assertSee('/sesi');

    $this->get(route('catalog.show', $service))
        ->assertOk()
        ->assertSee('150 menit')
        ->assertSee('kapasitas 4 orang per slot')
        ->assertSee('name="service_date"', false)
        ->assertDontSee('name="rental_start"', false);
});

test('carnival clothing created by admin is normalized and shown in customer catalog', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $category = Category::query()
        ->where('cat_name', 'like', '%Karnaval%')
        ->firstOrFail();

    $this->actingAs($admin)
        ->post(route('items.store'), [
            'name' => 'Kostum Karnaval Garuda',
            'description' => 'Pakaian karnaval bertema Nusantara.',
            'price' => 425000,
            'category_id' => $category->id,
            'item_type' => 'baju_adat',
            'adat_category' => '  Karnaval Nusantara  ',
            'gender' => 'Tidak Ditentukan',
            'is_active' => true,
        ])
        ->assertRedirect(route('items.index'));

    $item = Item::query()
        ->where('name', 'Kostum Karnaval Garuda')
        ->firstOrFail();

    expect($item->item_type)->toBe('pakaian')
        ->and($item->adat_category)->toBe('Karnaval Nusantara')
        ->and($item->category_id)->toBe($category->id);

    $this->get(route('catalog', ['category_id' => $category->id]))
        ->assertOk()
        ->assertSee('Katalog Pakaian')
        ->assertSee('Kostum Karnaval Garuda')
        ->assertSee('Karnaval Nusantara');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Kostum Karnaval Garuda');

    $this->get(route('catalog.show', $item))
        ->assertOk()
        ->assertSee('Pakaian')
        ->assertSee($category->cat_name);

    $this->actingAs($admin)
        ->get(route('items.index'))
        ->assertOk()
        ->assertSee('Kostum Karnaval Garuda')
        ->assertSee('Pakaian');
});

test('admin can create an item with a uniquely stored image', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $category = Category::query()
        ->where('cat_name', 'like', '%Karnaval%')
        ->firstOrFail();

    $this->actingAs($admin)
        ->post(route('items.store'), [
            'name' => 'Kostum Karnaval Bergambar',
            'description' => 'Menguji unggahan gambar saat menambah item.',
            'price' => 450000,
            'category_id' => $category->id,
            'item_type' => 'pakaian',
            'adat_category' => 'Karnaval Nusantara',
            'gender' => 'Tidak Ditentukan',
            'is_active' => true,
            'img' => UploadedFile::fake()
                ->image('kostum-karnaval.jpg', 800, 800)
                ->size(3000),
        ])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success');

    $item = Item::query()
        ->where('name', 'Kostum Karnaval Bergambar')
        ->firstOrFail();
    $imagePath = public_path('img_item_upload/'.$item->img);

    try {
        expect($item->img)
            ->toMatch('/^[0-9a-f-]{36}\.jpg$/')
            ->and(File::exists($imagePath))->toBeTrue();
    } finally {
        File::delete($imagePath);
    }
});

test('unknown inventory behavior is rejected instead of silently corrupting stock flow', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $category = Category::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('items.store'), [
            'name' => 'Item Tidak Valid',
            'price' => 100000,
            'category_id' => $category->id,
            'item_type' => 'jenis_tidak_dikenal',
            'gender' => 'Tidak Ditentukan',
            'is_active' => true,
        ])
        ->assertSessionHasErrors(['item_type']);

    $this->assertDatabaseMissing('items', [
        'name' => 'Item Tidak Valid',
    ]);
});

test('category connected to an item cannot be removed from admin', function (): void {
    $admin = User::factory()->create([
        'role_id' => Role::where('role_name', 'admin')->value('id'),
    ]);
    $item = Item::query()->firstOrFail();
    $category = $item->category()->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas(
            'error',
            'Kategori tidak dapat dihapus karena masih terhubung '
            .'dengan item aktif atau riwayat item.'
        );

    expect($category->fresh())->not->toBeNull();
});
