<?php

use App\Support\DishMotion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The moving picture of a dish. Dishes with a ready one by their name take it at once. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('motion')->nullable()->after('image');
            $table->boolean('motion_enabled')->default(true)->after('motion');
        });

        DB::table('products')->where('is_raw_material', false)->whereNull('deleted_at')
            ->orderBy('id')->get(['id', 'name', 'name_ar'])
            ->each(function (object $product): void {
                if ($motion = DishMotion::suggest($product->name, $product->name_ar)) {
                    DB::table('products')->where('id', $product->id)->update(['motion' => $motion]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['motion', 'motion_enabled']);
        });
    }
};
