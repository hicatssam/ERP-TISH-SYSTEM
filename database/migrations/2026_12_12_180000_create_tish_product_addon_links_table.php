<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// TISH-LINKED-PRODUCTS-V5087
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('tish_product_addon_links')) return;
        Schema::create('tish_product_addon_links',function(Blueprint $t){
            $t->id();
            $t->foreignId('source_product_id')->constrained('products')->cascadeOnDelete();
            $t->foreignId('parent_product_id')->constrained('products')->cascadeOnDelete();
            $t->string('state',12)->default('draft');
            $t->timestamps();
            $t->unique(['source_product_id','parent_product_id'],'tish_linked_product_pair');
            $t->index(['parent_product_id','state'],'tish_linked_product_lookup');
        });
    }
    public function down(): void {
        Schema::dropIfExists('tish_product_addon_links');
    }
};
