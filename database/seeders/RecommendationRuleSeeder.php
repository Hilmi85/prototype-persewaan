<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\RecommendationRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecommendationRuleSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            [
                'rule_code' => 'WEDDING_JAVA_MAKEUP',
                'rule_name' => 'Pernikahan Adat Jawa dengan Rias',
                'bundle_code' => 'WEDDING_JAVA_COMPLETE',
                'jenis_acara' => 'Pernikahan',
                'kategori_adat' => 'Jawa',
                'gender' => null,
                'butuh_rias' => true,
                'budget' => null,
                'priority' => 10,
                'notes' => 'Prioritas 1: acara Pernikahan, adat Jawa, dan membutuhkan rias.',
            ],
            [
                'rule_code' => 'GRADUATION_WOMEN_MAKEUP',
                'rule_name' => 'Wisuda Putri dengan Rias',
                'bundle_code' => 'GRADUATION_WOMEN',
                'jenis_acara' => 'Wisuda',
                'kategori_adat' => null,
                'gender' => 'Perempuan',
                'butuh_rias' => true,
                'budget' => null,
                'priority' => 20,
                'notes' => 'Prioritas 1: acara Wisuda, perempuan, dan membutuhkan rias.',
            ],
            [
                'rule_code' => 'LOW_BUDGET',
                'rule_name' => 'Rekomendasi Paket Hemat',
                'bundle_code' => 'ECONOMY_PACKAGE',
                'jenis_acara' => null,
                'kategori_adat' => null,
                'gender' => null,
                'butuh_rias' => null,
                'budget' => 'Rendah',
                'priority' => 100,
                'notes' => 'Prioritas 2: budget Rendah.',
            ],
            [
                'rule_code' => 'DEFAULT_CUSTOM',
                'rule_name' => 'Fallback Paket Custom',
                'bundle_code' => 'CUSTOM_PACKAGE',
                'jenis_acara' => null,
                'kategori_adat' => null,
                'gender' => null,
                'butuh_rias' => null,
                'budget' => null,
                'priority' => 999,
                'notes' => 'Prioritas 3: fallback jika tidak ada rule lain yang cocok.',
            ],
        ];

        DB::transaction(function () use ($definitions): void {
            foreach ($definitions as $definition) {
                $bundleCode = $definition['bundle_code'];
                unset($definition['bundle_code']);
                $bundle = Bundle::where('bundle_code', $bundleCode)->firstOrFail();

                RecommendationRule::updateOrCreate(
                    ['rule_code' => $definition['rule_code']],
                    array_merge($definition, [
                        'bundle_id' => $bundle->id,
                        'is_active' => true,
                    ])
                );
            }
        });
    }
}
