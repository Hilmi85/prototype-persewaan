<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\RecommendationRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecommendationRuleSeeder extends Seeder
{
    /**
     * Seeder mengikuti contoh IF-THEN
     * pada proposal skripsi.
     *
     * Seeder dijalankan setelah bundle dibuat.
     */
    public function run(): void
    {
        $ruleDefinitions = [
            [
                'rule_code' =>
                    'RULE-PENGANTIN-JAWA-LENGKAP',

                'rule_name' =>
                    'Pernikahan Adat Jawa dengan Rias',

                'bundle_name' =>
                    'Paket Pengantin Jawa Lengkap',

                'jenis_acara' =>
                    'Pernikahan',

                'kategori_adat' =>
                    'Jawa',

                'gender' =>
                    null,

                'butuh_rias' =>
                    true,

                'budget' =>
                    null,

                'priority' =>
                    10,

                'notes' =>
                    'IF jenis_acara = Pernikahan AND kategori_adat = Jawa AND butuh_rias = Ya THEN Paket Pengantin Jawa Lengkap.',
            ],

            [
                'rule_code' =>
                    'RULE-WISUDA-PUTRI-RIAS',

                'rule_name' =>
                    'Wisuda Putri dengan Rias',

                'bundle_name' =>
                    'Paket Wisuda Putri',

                'jenis_acara' =>
                    'Wisuda',

                'kategori_adat' =>
                    null,

                'gender' =>
                    'Perempuan',

                'butuh_rias' =>
                    true,

                'budget' =>
                    null,

                'priority' =>
                    20,

                'notes' =>
                    'IF jenis_acara = Wisuda AND gender = Perempuan AND butuh_rias = Ya THEN Paket Wisuda Putri.',
            ],

            [
                'rule_code' =>
                    'RULE-BUDGET-RENDAH',

                'rule_name' =>
                    'Rekomendasi Paket Hemat',

                'bundle_name' =>
                    'Paket Hemat',

                'jenis_acara' =>
                    null,

                'kategori_adat' =>
                    null,

                'gender' =>
                    null,

                'butuh_rias' =>
                    null,

                'budget' =>
                    'Rendah',

                'priority' =>
                    90,

                'notes' =>
                    'IF budget = Rendah THEN Paket Hemat.',
            ],

            [
                'rule_code' =>
                    'RULE-DEFAULT-CUSTOM',

                'rule_name' =>
                    'Default Paket Custom',

                'bundle_name' =>
                    'Paket Custom',

                'jenis_acara' =>
                    null,

                'kategori_adat' =>
                    null,

                'gender' =>
                    null,

                'butuh_rias' =>
                    null,

                'budget' =>
                    null,

                'priority' =>
                    999,

                'notes' =>
                    'ELSE tampilkan Paket Custom.',
            ],
        ];

        DB::transaction(
            function () use (
                $ruleDefinitions
            ): void {
                foreach (
                    $ruleDefinitions as $definition
                ) {
                    /**
                     * Seeder tidak membuat bundle baru.
                     *
                     * Seeder hanya menghubungkan rule
                     * dengan bundle yang telah tersedia.
                     */
                    $bundle = Bundle::query()
                        ->where(
                            'is_active',
                            true
                        )
                        ->whereRaw(
                            'LOWER(TRIM(bundle_name)) = ?',
                            [
                                mb_strtolower(
                                    trim(
                                        $definition[
                                            'bundle_name'
                                        ]
                                    )
                                ),
                            ]
                        )
                        ->first();

                    if (!$bundle) {
                        $this->command?->warn(
                            'Rule '
                            . $definition['rule_code']
                            . ' dilewati karena bundle "'
                            . $definition['bundle_name']
                            . '" belum tersedia atau masih nonaktif.'
                        );

                        continue;
                    }

                    RecommendationRule::updateOrCreate(
                        [
                            'rule_code' =>
                                $definition[
                                    'rule_code'
                                ],
                        ],
                        [
                            'rule_name' =>
                                $definition[
                                    'rule_name'
                                ],

                            'bundle_id' =>
                                $bundle->id,

                            'jenis_acara' =>
                                $definition[
                                    'jenis_acara'
                                ],

                            'kategori_adat' =>
                                $definition[
                                    'kategori_adat'
                                ],

                            'gender' =>
                                $definition[
                                    'gender'
                                ],

                            'butuh_rias' =>
                                $definition[
                                    'butuh_rias'
                                ],

                            'budget' =>
                                $definition[
                                    'budget'
                                ],

                            'priority' =>
                                $definition[
                                    'priority'
                                ],

                            'is_active' =>
                                true,

                            'notes' =>
                                $definition[
                                    'notes'
                                ],
                        ]
                    );

                    $this->command?->info(
                        'Rule '
                        . $definition['rule_code']
                        . ' berhasil disiapkan.'
                    );
                }
            }
        );
    }
}
