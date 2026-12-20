<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('created_by');
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'status']);
        });

        Schema::create('inventory_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reconciliation_id')
                ->constrained('inventory_reconciliations')
                ->restrictOnDelete();

            $table->unsignedBigInteger('product_id');

            $table->decimal('book_quantity', 14, 3);
            $table->decimal('book_unit_cost', 14, 4);

            $table->decimal('actual_quantity', 14, 3)->nullable();
            $table->decimal('verified_unit_cost', 14, 4)->nullable();

            $table->decimal('deferred_quantity', 14, 3)->default(0);

            $table->timestamp('counted_at')->nullable();
            $table->unsignedBigInteger('counted_by')->nullable();

            $table->unsignedBigInteger('movement_watermark')->nullable();

            $table->json('batch_snapshot')->nullable();
            $table->json('deferred_snapshot')->nullable();

            $table->string('status', 24)->default('not_counted');
            $table->unsignedInteger('revision')->default(1);

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['reconciliation_id', 'product_id'],
                'iri_recon_product_unique'
            );
        });

        Schema::create('inventory_reconciliation_batches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reconciliation_item_id')
                ->constrained(
                    'inventory_reconciliation_items',
                    'id',
                    'irb_item_fk'
                )->restrictOnDelete();

            $table->unsignedBigInteger('existing_batch_id')->nullable();

            $table->string('batch_number', 100)->nullable();

            $table->decimal('actual_quantity', 14, 3);
            $table->decimal('verified_unit_cost', 14, 4)->nullable();

            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date')->nullable();

            $table->string('condition', 24)->default('unverified');

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Automatic rollback disabled to protect saved reconciliation data.'
        );
    }
};
