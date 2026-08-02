<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemVariantSeeder extends Seeder
{
    public function run(): void
    {
        $variants = [
            [
                'item_name' => 'Kebaya Jawa Putri',
                'sku_code' => 'KJP-S',
                'size' => 'S',
                'color' => 'Merah',
                'stock' => 3,
                'available_stock' => 3,
                'daily_price' => 250000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'item_name' => 'Kebaya Jawa Putri',
                'sku_code' => 'KJP-M',
                'size' => 'M',
                'color' => 'Merah',
                'stock' => 5,
                'available_stock' => 5,
                'daily_price' => 250000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'item_name' => 'Beskap Jawa Putra',
                'sku_code' => 'BJP-L',
                'size' => 'L',
                'color' => 'Hitam',
                'stock' => 4,
                'available_stock' => 4,
                'daily_price' => 275000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'item_name' => 'Siger Pengantin',
                'sku_code' => 'SGR-STD',
                'size' => 'All Size',
                'color' => 'Emas',
                'stock' => 3,
                'available_stock' => 3,
                'daily_price' => 100000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($variants as $variant) {
            $itemName = $variant['item_name'];
            unset($variant['item_name']);
            $variant['item_id'] = Item::where('name', $itemName)->value('id');

            DB::table('item_variants')->updateOrInsert(
                ['sku_code' => $variant['sku_code']],
                $variant
            );
        }
    }
}
