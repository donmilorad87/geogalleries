<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Site settings edited in the admin portal (App\Models\Setting): store currency, author share, listing pricing.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->json('value');
            $table->timestamps();
        });

        // One row per payment gateway (stripe, paypal, nestpay); credentials are encrypted with APP_KEY.
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->boolean('enabled')->default(false);
            $table->boolean('test_mode')->default(true);
            $table->text('credentials')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
        Schema::dropIfExists('settings');
    }
};
