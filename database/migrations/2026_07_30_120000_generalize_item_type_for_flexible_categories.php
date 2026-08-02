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
            $table->string('item_type', 50)
                ->default('pakaian')
                ->change();
        });

        DB::table('items')
            ->whereIn('item_type', [
                'baju_adat',
                'baju adat',
                'pakaian_adat',
                'pakaian adat',
                'baju_karnaval',
                'baju karnaval',
                'pakaian_karnaval',
                'pakaian karnaval',
            ])
            ->update(['item_type' => 'pakaian']);
    }

    public function down(): void
    {
        DB::table('items')
            ->where('item_type', 'pakaian')
            ->update(['item_type' => 'baju_adat']);

        DB::table('items')
            ->whereNotIn('item_type', [
                'baju_adat',
                'aksesoris',
                'jasa_rias',
            ])
            ->update(['item_type' => 'baju_adat']);

        Schema::table('items', function (Blueprint $table): void {
            $table->enum('item_type', [
                'baju_adat',
                'aksesoris',
                'jasa_rias',
            ])
                ->default('baju_adat')
                ->change();
        });
    }
};
