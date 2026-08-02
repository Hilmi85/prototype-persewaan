<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Item;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BundleSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            [
                'bundle_code' => 'WEDDING_JAVA_COMPLETE',
                'bundle_name' => 'Paket Pengantin Jawa Lengkap',
                'description' => 'Paket lengkap untuk acara pernikahan adat Jawa dengan jasa rias.',
                'package_category' => 'Pernikahan',
                'jenis_acara' => 'Pernikahan',
                'kategori_adat' => 'Jawa',
                'gender' => 'Tidak Ditentukan',
                'butuh_rias' => true,
                'budget_category' => 'Tinggi',
                'price' => 850000,
                'deposit' => 250000,
                'rental_duration_days' => 1,
                'terms_conditions' => 'Varian pakaian dipilih saat checkout dan wajib dikembalikan sesuai jadwal.',
                'is_custom' => false,
                'items' => [
                    'Kebaya Jawa Putri' => 1,
                    'Siger Pengantin' => 1,
                    'Paket Rias Pengantin' => 1,
                ],
            ],
            [
                'bundle_code' => 'GRADUATION_WOMEN',
                'bundle_name' => 'Paket Wisuda Putri',
                'description' => 'Paket wisuda putri dengan pakaian dan layanan rias.',
                'package_category' => 'Wisuda',
                'jenis_acara' => 'Wisuda',
                'kategori_adat' => 'Tidak Ada',
                'gender' => 'Perempuan',
                'butuh_rias' => true,
                'budget_category' => 'Menengah',
                'price' => 550000,
                'deposit' => 150000,
                'rental_duration_days' => 1,
                'terms_conditions' => 'Varian pakaian dipilih saat checkout.',
                'is_custom' => false,
                'items' => [
                    'Kebaya Jawa Putri' => 1,
                    'Paket Rias Wisuda' => 1,
                ],
            ],
            [
                'bundle_code' => 'ECONOMY_PACKAGE',
                'bundle_name' => 'Paket Hemat',
                'description' => 'Paket dasar dengan harga terjangkau.',
                'package_category' => 'Hemat',
                'jenis_acara' => null,
                'kategori_adat' => null,
                'gender' => 'Tidak Ditentukan',
                'butuh_rias' => false,
                'budget_category' => 'Rendah',
                'price' => 300000,
                'deposit' => 100000,
                'rental_duration_days' => 1,
                'terms_conditions' => 'Pilihan varian mengikuti stok yang tersedia.',
                'is_custom' => false,
                'items' => ['Kebaya Jawa Putri' => 1],
            ],
            [
                'bundle_code' => 'CUSTOM_PACKAGE',
                'bundle_name' => 'Paket Custom',
                'description' => 'Paket konsultasi yang komponen dan harganya disesuaikan dengan kebutuhan customer.',
                'package_category' => 'Custom',
                'jenis_acara' => null,
                'kategori_adat' => null,
                'gender' => 'Tidak Ditentukan',
                'butuh_rias' => false,
                'budget_category' => 'Custom',
                'price' => 0,
                'deposit' => 0,
                'rental_duration_days' => 1,
                'terms_conditions' => 'Harga final dikonfirmasi admin sebelum pembayaran.',
                'is_custom' => true,
                'items' => ['Konsultasi Paket Custom' => 1],
            ],
        ];

        DB::transaction(function () use ($definitions): void {
            foreach ($definitions as $definition) {
                $items = $definition['items'];
                unset($definition['items']);

                $bundle = Bundle::withTrashed()
                    ->where('bundle_code', $definition['bundle_code'])
                    ->orWhereRaw('LOWER(TRIM(bundle_name)) = ?', [
                        mb_strtolower(trim($definition['bundle_name'])),
                    ])
                    ->first() ?? new Bundle;

                $bundle->fill(array_merge($definition, [
                    'is_active' => true,
                    'deleted_at' => null,
                ]))->save();

                $sync = [];
                foreach ($items as $itemName => $quantity) {
                    $itemId = Item::where('name', $itemName)->value('id');
                    if ($itemId) {
                        $sync[$itemId] = [
                            'quantity' => $quantity,
                            'is_required' => true,
                        ];
                    }
                }
                $bundle->items()->sync($sync);
            }
        });
    }
}
