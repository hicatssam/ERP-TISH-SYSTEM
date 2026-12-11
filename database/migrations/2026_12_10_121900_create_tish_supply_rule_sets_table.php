<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('tish_supply_rule_sets', function (Blueprint $table) {

            $table->id();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('material_id');
            $table->unsignedInteger('quantity');
            $table->json('product_ids');
            $table->json('service_types');
            $table->boolean('enabled')->default(false);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->timestamps();

            $table->unique(
                ['location_id','material_id'],
                'tish_supply_rule_location_material'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tish_supply_rule_sets');
    }
};
