<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->normalizeBudgetEnums();
        $this->normalizeLegacyOptionValues();

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        Schema::table('bundles', function (Blueprint $table): void {
            $table->string('package_category')->nullable()->after('description');
            $table->decimal('deposit', 12, 2)->default(0)->after('price');
            $table->unsignedInteger('rental_duration_days')->default(1)->after('deposit');
            $table->text('terms_conditions')->nullable()->after('rental_duration_days');
            $table->string('image_path')->nullable()->after('terms_conditions');
            $table->softDeletes();
        });

        Schema::create('recommendation_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_id')->nullable()->index();
            $table->foreignId('recommendation_rule_id')
                ->nullable()
                ->constrained('recommendation_rules')
                ->nullOnDelete();
            $table->foreignId('recommended_bundle_id')
                ->nullable()
                ->constrained('bundles')
                ->nullOnDelete();
            $table->string('matched_rule')->nullable();
            $table->string('status', 40);
            $table->text('reason')->nullable();
            $table->json('input_normalized');
            $table->date('rental_start')->nullable();
            $table->date('rental_end')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->text('event_location')->nullable();
            $table->text('customer_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('recommended_bundle_id')
                ->nullable()
                ->after('user_id')
                ->constrained('bundles')
                ->nullOnDelete();
            $table->foreignId('recommendation_history_id')
                ->nullable()
                ->after('recommended_bundle_id')
                ->constrained('recommendation_histories')
                ->nullOnDelete();
            $table->string('checkout_token', 100)->nullable()->unique()->after('order_code');
            $table->unsignedInteger('package_quantity')->default(1)->after('budget');
            $table->unsignedInteger('rental_days')->default(1)->after('package_quantity');
            $table->decimal('deposit_total', 12, 2)->default(0)->after('tax');
            $table->decimal('additional_fee', 12, 2)->default(0)->after('deposit_total');
            $table->decimal('delivery_fee', 12, 2)->default(0)->after('additional_fee');
            $table->decimal('discount_total', 12, 2)->default(0)->after('delivery_fee');
            $table->text('event_location')->nullable()->after('note');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('idempotency_key', 100)->nullable()->unique()->after('payment_code');
            $table->string('last_notification_hash', 64)->nullable()->after('notification_payload');
        });

        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('event_key', 100)->unique();
            $table->string('gateway', 30)->default('midtrans');
            $table->string('gateway_status')->nullable();
            $table->string('mapped_status', 30);
            $table->json('payload')->nullable();
            $table->timestamp('processed_at');
            $table->timestamps();
        });

        if ($this->isMySqlFamily()) {
            DB::statement(
                "ALTER TABLE orders MODIFY status ENUM(
                    'pending',
                    'confirmed',
                    'booked',
                    'in_progress',
                    'completed',
                    'success',
                    'cancelled',
                    'expired'
                ) NOT NULL DEFAULT 'pending'"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'last_notification_hash']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recommendation_history_id');
            $table->dropConstrainedForeignId('recommended_bundle_id');
            $table->dropUnique(['checkout_token']);
            $table->dropColumn([
                'checkout_token',
                'package_quantity',
                'rental_days',
                'deposit_total',
                'additional_fee',
                'delivery_fee',
                'discount_total',
                'event_location',
            ]);
        });

        Schema::dropIfExists('recommendation_histories');

        Schema::table('bundles', function (Blueprint $table): void {
            $table->dropColumn([
                'package_category',
                'deposit',
                'rental_duration_days',
                'terms_conditions',
                'image_path',
                'deleted_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('email_verified_at');
        });
    }

    private function normalizeBudgetEnums(): void
    {
        if ($this->isMySqlFamily()) {
            DB::statement(
                "ALTER TABLE bundles MODIFY budget_category ENUM(
                    'Rendah', 'Sedang', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
            DB::statement(
                "ALTER TABLE recommendation_rules MODIFY budget ENUM(
                    'Rendah', 'Sedang', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
            DB::statement(
                "ALTER TABLE orders MODIFY budget ENUM(
                    'Rendah', 'Sedang', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
        } else {
            // SQLite merepresentasikan enum lama sebagai CHECK constraint.
            // Ubah ke string agar data canonical baru dapat diuji lintas DB.
            Schema::table('bundles', function (Blueprint $table): void {
                $table->string('budget_category')->nullable()->change();
            });
            Schema::table('recommendation_rules', function (Blueprint $table): void {
                $table->string('budget')->nullable()->change();
            });
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('budget')->nullable()->change();
            });
        }

        DB::table('bundles')->where('budget_category', 'Sedang')->update([
            'budget_category' => 'Menengah',
        ]);
        DB::table('recommendation_rules')->where('budget', 'Sedang')->update([
            'budget' => 'Menengah',
        ]);
        DB::table('orders')->where('budget', 'Sedang')->update([
            'budget' => 'Menengah',
        ]);

        if ($this->isMySqlFamily()) {
            DB::statement(
                "ALTER TABLE bundles MODIFY budget_category ENUM(
                    'Rendah', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
            DB::statement(
                "ALTER TABLE recommendation_rules MODIFY budget ENUM(
                    'Rendah', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
            DB::statement(
                "ALTER TABLE orders MODIFY budget ENUM(
                    'Rendah', 'Menengah', 'Tinggi', 'Custom'
                ) NULL"
            );
        }
    }

    private function isMySqlFamily(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function normalizeLegacyOptionValues(): void
    {
        foreach (['bundles', 'recommendation_rules', 'orders'] as $table) {
            DB::table($table)
                ->whereRaw('LOWER(TRIM(jenis_acara)) = ?', ['photoshoot'])
                ->update(['jenis_acara' => 'Pemotretan']);
            DB::table($table)
                ->whereRaw('LOWER(TRIM(jenis_acara)) = ?', ['wedding'])
                ->update(['jenis_acara' => 'Pernikahan']);
        }

        foreach (['bundles', 'recommendation_rules', 'orders', 'items'] as $table) {
            $genderColumn = 'gender';
            DB::table($table)
                ->whereIn($genderColumn, ['Unisex', 'Couple', 'Anak'])
                ->update([$genderColumn => 'Tidak Ditentukan']);
        }

        foreach ([
            ['bundles', 'kategori_adat'],
            ['recommendation_rules', 'kategori_adat'],
            ['orders', 'kategori_adat'],
            ['items', 'adat_category'],
        ] as [$table, $column]) {
            DB::table($table)
                ->whereRaw("LOWER(TRIM({$column})) = ?", ['modern'])
                ->update([$column => 'Tidak Ada']);
        }

        DB::table('rental_bookings')
            ->whereRaw('LOWER(TRIM(event_type)) = ?', ['photoshoot'])
            ->update(['event_type' => 'Pemotretan']);
        DB::table('rental_bookings')
            ->whereIn('gender', ['Unisex', 'Couple', 'Anak'])
            ->update(['gender' => 'Tidak Ditentukan']);
    }
};
