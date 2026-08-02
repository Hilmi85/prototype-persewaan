<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\ItemOptions;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\File;

class ItemFactory extends Factory
{
    public function definition(): array
    {
        $imagePath = public_path('img_item_upload');
        $images = [];

        if (File::exists($imagePath)) {
            $images = collect(File::files($imagePath))
                ->filter(function ($file) {
                    return in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp']);
                })
                ->map(function ($file) {
                    return $file->getFilename();
                })
                ->values()
                ->toArray();
        }

        $itemType = $this->faker->randomElement(ItemOptions::values());
        $categoryKeyword = match ($itemType) {
            ItemOptions::TYPE_CLOTHING => 'adat',
            ItemOptions::TYPE_ACCESSORY => 'aksesoris',
            ItemOptions::TYPE_MAKEUP_SERVICE => 'rias',
            default => '',
        };
        $categoryId = Category::query()
            ->when(
                $categoryKeyword,
                fn ($query) => $query->whereRaw(
                    'LOWER(cat_name) LIKE ?',
                    ['%'.$categoryKeyword.'%']
                )
            )
            ->inRandomOrder()
            ->value('id')
            ?? Category::query()->value('id')
            ?? 1;

        return [
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->sentence(),
            'price' => $this->faker->randomFloat(2, 50000, 500000),
            'category_id' => $categoryId,

            'item_type' => $itemType,
            'adat_category' => ItemOptions::isClothing($itemType)
                ? $this->faker->randomElement(['Jawa', 'Sunda', 'Bali', 'Karnaval Nusantara'])
                : null,
            'gender' => $this->faker->randomElement([
                'Laki-laki',
                'Perempuan',
                'Tidak Ditentukan',
            ]),

            'img' => ! empty($images)
                ? $this->faker->randomElement($images)
                : 'default.jpg',

            'is_active' => $this->faker->boolean(90),
        ];
    }
}
