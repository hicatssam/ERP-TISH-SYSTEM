<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The cashier's window says the phone is optional; a customer without one could not be saved. */
    public function up(): void
    {
        $phone = collect(Schema::getColumns('customers'))->firstWhere('name', 'phone');
        if (! $phone || $phone['nullable']) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Customers saved without a phone would block the old rule.
    }
};
