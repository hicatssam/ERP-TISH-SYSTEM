<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empty for every item already on the menu: only an item added from now on is announced as new.
        Schema::table('restaurant_menu_items', function (Blueprint $table): void {
            $table->timestamp('new_until')->nullable();
        });

        // Today's subscribers agreed to meal reminders only. Offers go to those who say yes to offers.
        Schema::table('tish_meal_push_subscriptions', function (Blueprint $table): void {
            $table->timestamp('offers_consented_at')->nullable();
        });

        Schema::create('tish_offer_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('title_ar', 60);
            $table->string('body_ar', 160);
            $table->string('title_en', 60)->nullable();
            $table->string('body_en', 160)->nullable();
            $table->string('image')->nullable();
            $table->string('schedule', 10); // once | weekly
            $table->dateTime('send_at')->nullable(); // once, UTC
            $table->unsignedTinyInteger('weekday')->nullable(); // weekly, 1 Monday .. 7 Sunday
            $table->string('send_time', 5)->nullable(); // weekly, restaurant time
            $table->date('ends_on')->nullable();
            $table->string('status', 10)->default('active'); // active | paused | finished | cancelled
            $table->timestamps();
            $table->index(['location_id', 'status']);
        });

        Schema::create('tish_offer_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('tish_offer_campaigns')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->date('run_date');
            $table->dateTime('due_at');
            $table->string('status', 10)->default('sending'); // sending | done | skipped
            $table->string('reason', 20)->nullable();
            $table->unsignedInteger('targeted')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->timestamps();
            $table->unique(['campaign_id', 'run_date']);
            $table->index(['location_id', 'run_date']);
        });

        Schema::create('tish_offer_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained('tish_offer_runs')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('tish_meal_push_subscriptions')->cascadeOnDelete();
            $table->string('open_token', 40)->unique();
            $table->string('status', 10)->default('sending'); // sending | sent | failed
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();
            $table->unique(['run_id', 'subscription_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tish_offer_deliveries');
        Schema::dropIfExists('tish_offer_runs');
        Schema::dropIfExists('tish_offer_campaigns');
        Schema::table('tish_meal_push_subscriptions', fn (Blueprint $table) => $table->dropColumn('offers_consented_at'));
        Schema::table('restaurant_menu_items', fn (Blueprint $table) => $table->dropColumn('new_until'));
    }
};
