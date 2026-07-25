<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'recommendation_rules',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->string('rule_code')
                    ->nullable()
                    ->unique();

                $table->string('rule_name');

                /**
                 * Rule wajib mempunyai output bundle.
                 *
                 * restrictOnDelete mencegah bundle dihapus
                 * jika masih digunakan oleh basis pengetahuan.
                 */
                $table
                    ->foreignId('bundle_id')
                    ->constrained('bundles')
                    ->restrictOnDelete();

                /**
                 * Lima kondisi inti.
                 *
                 * Nilai null berarti wildcard:
                 * berlaku untuk seluruh nilai.
                 */
                $table
                    ->string('jenis_acara')
                    ->nullable();

                $table
                    ->string('kategori_adat')
                    ->nullable();

                $table
                    ->string('gender', 20)
                    ->nullable();

                $table
                    ->boolean('butuh_rias')
                    ->nullable();

                $table
                    ->enum(
                        'budget',
                        [
                            'Rendah',
                            'Sedang',
                            'Tinggi',
                        ]
                    )
                    ->nullable();

                $table
                    ->unsignedInteger('priority')
                    ->default(1);

                $table
                    ->boolean('is_active')
                    ->default(true);

                $table
                    ->text('notes')
                    ->nullable();

                $table->timestamps();

                /**
                 * Index untuk mempercepat pencarian
                 * rule aktif dan kondisi IF.
                 */
                $table->index(
                    [
                        'is_active',
                        'priority',
                    ],
                    'rr_active_priority_idx'
                );

                $table->index(
                    'jenis_acara',
                    'rr_jenis_acara_idx'
                );

                $table->index(
                    'kategori_adat',
                    'rr_kategori_adat_idx'
                );

                $table->index(
                    'gender',
                    'rr_gender_idx'
                );

                $table->index(
                    'butuh_rias',
                    'rr_butuh_rias_idx'
                );

                $table->index(
                    'budget',
                    'rr_budget_idx'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'recommendation_rules'
        );
    }
};
