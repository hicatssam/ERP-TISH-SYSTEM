<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_reconciliation_valuations',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('reconciliation_id');
                $table->unsignedBigInteger('reconciliation_item_id');
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('created_by');

                $table->decimal('quantity', 12, 3);
                $table->decimal('old_unit_cost', 16, 4);
                $table->decimal('new_unit_cost', 16, 4);

                $table->decimal('old_value', 24, 4);
                $table->decimal('new_value', 24, 4);
                $table->decimal('value_difference', 24, 4);

                $table->string('idempotency_key', 150)->unique();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(
                    'reconciliation_item_id',
                    'irv_item_unique'
                );

                $table->index(
                    ['location_id', 'product_id'],
                    'irv_location_product_idx'
                );

                $table->foreign(
                    'reconciliation_item_id',
                    'irv_item_fk'
                )->references('id')
                 ->on('inventory_reconciliation_items')
                 ->restrictOnDelete();

                $table->foreign(
                    'reconciliation_id',
                    'irv_document_fk'
                )->references('id')
                 ->on('inventory_reconciliations')
                 ->restrictOnDelete();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_reconciliation_valuations'
        );
    }
};
