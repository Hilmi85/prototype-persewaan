<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('service_pricing_type', 30)
                ->nullable()
                ->after('price');
            $table->unsignedInteger('service_duration_minutes')
                ->nullable()
                ->after('service_pricing_type');
            $table->unsignedInteger('service_slot_capacity')
                ->nullable()
                ->after('service_duration_minutes');
        });

        DB::table('items')
            ->whereIn('item_type', ['jasa_rias'])
            ->update([
                'service_pricing_type' => 'per_person',
                'service_duration_minutes' => 90,
                'service_slot_capacity' => 1,
            ]);

        Schema::create('service_appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('order_item_id')
                ->nullable()
                ->constrained('order_items')
                ->nullOnDelete();
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            $table->string('appointment_code', 40)->unique();
            $table->date('appointment_date')->index();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->index();
            $table->unsignedInteger('people_count')->default(1);
            $table->unsignedInteger('duration_minutes');
            $table->string('pricing_type', 30);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->string('location_type', 30)->default('salon');
            $table->text('location_address')->nullable();
            $table->string('source_type', 20)->default('direct');
            $table->string('appointment_status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(
                ['item_id', 'appointment_date', 'appointment_status'],
                'service_appointments_availability_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_appointments');

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn([
                'service_pricing_type',
                'service_duration_minutes',
                'service_slot_capacity',
            ]);
        });
    }
};
