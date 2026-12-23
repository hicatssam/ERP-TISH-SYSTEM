<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_reconciliation_deferred_settlements',
            function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('reconciliation_id');
                $table->unsignedBigInteger('reconciliation_item_id');
                $table->unsignedBigInteger('consumption_id');
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('product_id');

                $table->decimal('consumed_quantity', 14, 3);
                $table->decimal('previously_settled_quantity', 14, 3)
                    ->default(0);

                $table->decimal('settled_quantity', 14, 3);

                $table->unsignedInteger('consumption_revision');
                $table->unsignedBigInteger('settled_by');
                $table->timestamp('counted_at');

                $table->string('idempotency_key', 150)->unique('irds_idempotency_unique');

                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(
                    ['reconciliation_item_id', 'consumption_id'],
                    'irds_item_consumption_unique'
                );

                $table->index(
                    ['location_id', 'product_id'],
                    'irds_location_product_idx'
                );

                $table->index(
                    'consumption_id',
                    'irds_consumption_idx'
                );

                $table->foreign(
                    'reconciliation_id',
                    'irds_document_fk'
                )->references('id')
                    ->on('inventory_reconciliations')
                    ->restrictOnDelete();

                $table->foreign(
                    'reconciliation_item_id',
                    'irds_item_fk'
                )->references('id')
                    ->on('inventory_reconciliation_items')
                    ->restrictOnDelete();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_reconciliation_deferred_settlements'
        );
    }
};
