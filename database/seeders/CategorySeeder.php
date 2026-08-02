<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'keyword' => 'adat',
                'cat_name' => 'Pakaian Adat',
                'description' => 'Kategori pakaian adat',
            ],
            [
                'keyword' => 'karnaval',
                'cat_name' => 'Pakaian Karnaval',
                'description' => 'Kategori pakaian karnaval',
            ],
            [
                'keyword' => 'aksesoris',
                'cat_name' => 'Aksesoris',
                'description' => 'Kategori aksesoris pelengkap',
            ],
            [
                'keyword' => 'rias',
                'cat_name' => 'Jasa Rias',
                'description' => 'Kategori layanan rias',
            ],
        ];

        foreach ($categories as $category) {
            $exists = DB::table('categories')
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(cat_name) LIKE ?', [
                    '%'.mb_strtolower($category['keyword']).'%',
                ])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('categories')->updateOrInsert(
                ['cat_name' => $category['cat_name']],
                [
                    'description' => $category['description'],
                    'deleted_at' => null,
                ]
            );
        }
    }
}
