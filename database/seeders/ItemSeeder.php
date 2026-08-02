<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $femaleClothingCategoryId = $this->categoryId(
            ['adat', 'wanita', 'dewasa'],
            'adat'
        );
        $maleClothingCategoryId = $this->categoryId(
            ['adat', 'pria', 'dewasa'],
            'adat'
        );
        $accessoryCategoryId = $this->categoryId(['aksesoris']);
        $makeupCategoryId = $this->categoryId(['rias']);

        $items = [
            [
                'name' => 'Kebaya Jawa Putri',
                'description' => 'Pakaian adat wanita untuk acara pernikahan dan wisuda',
                'price' => 250000,
                'category_id' => $femaleClothingCategoryId,
                'item_type' => 'pakaian',
                'adat_category' => 'Jawa',
                'gender' => 'Perempuan',
                'img' => 'kebaya-jawa-putri.jpg',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Beskap Jawa Putra',
                'description' => 'Pakaian adat pria untuk acara lamaran dan pernikahan',
                'price' => 275000,
                'category_id' => $maleClothingCategoryId,
                'item_type' => 'pakaian',
                'adat_category' => 'Jawa',
                'gender' => 'Laki-laki',
                'img' => 'beskap-jawa-putra.jpg',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Siger Pengantin',
                'description' => 'Aksesoris kepala untuk pengantin adat',
                'price' => 100000,
                'category_id' => $accessoryCategoryId,
                'item_type' => 'aksesoris',
                'adat_category' => 'Jawa',
                'gender' => 'Perempuan',
                'img' => 'siger-pengantin.jpg',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Paket Rias Pengantin',
                'description' => 'Layanan rias untuk acara pernikahan',
                'price' => 500000,
                'service_pricing_type' => 'per_person',
                'service_duration_minutes' => 120,
                'service_slot_capacity' => 2,
                'category_id' => $makeupCategoryId,
                'item_type' => 'jasa_rias',
                'adat_category' => null,
                'gender' => 'Perempuan',
                'img' => 'rias-pengantin.jpg',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Paket Rias Wisuda',
                'description' => 'Layanan rias untuk acara wisuda',
                'price' => 300000,
                'service_pricing_type' => 'per_person',
                'service_duration_minutes' => 90,
                'service_slot_capacity' => 3,
                'category_id' => $makeupCategoryId,
                'item_type' => 'jasa_rias',
                'adat_category' => null,
                'gender' => 'Perempuan',
                'img' => 'rias-wisuda.jpg',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Konsultasi Paket Custom',
                'description' => 'Layanan konsultasi untuk kebutuhan paket yang disusun khusus',
                'price' => 0,
                'service_pricing_type' => 'per_session',
                'service_duration_minutes' => 60,
                'service_slot_capacity' => 1,
                'category_id' => $makeupCategoryId,
                'item_type' => 'jasa_rias',
                'adat_category' => null,
                'gender' => 'Tidak Ditentukan',
                'img' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($items as $item) {
            // Mengaktifkan kembali item inti bila sebelumnya pernah di-soft-delete.
            $item['deleted_at'] = null;

            DB::table('items')->updateOrInsert(
                ['name' => $item['name']],
                $item
            );
        }
    }

    private function categoryId(
        array $keywords,
        ?string $fallbackKeyword = null
    ): int {
        $query = DB::table('categories')
            ->whereNull('deleted_at');

        foreach ($keywords as $keyword) {
            $query->whereRaw('LOWER(cat_name) LIKE ?', [
                '%'.mb_strtolower($keyword).'%',
            ]);
        }

        $categoryId = $query->orderBy('id')->value('id');

        if (! $categoryId && $fallbackKeyword) {
            return $this->categoryId([$fallbackKeyword]);
        }

        if (! $categoryId) {
            throw new \RuntimeException(
                'Kategori item tidak ditemukan untuk: '.implode(', ', $keywords)
            );
        }

        return (int) $categoryId;
    }
}
