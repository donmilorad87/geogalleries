<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cart: an order holds several products (order_items, each with its own price and author share); refunds. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->unsignedInteger('price_cents');
            $table->unsignedTinyInteger('author_share_percent');
            $table->json('store_photo_ids'); // the product's photos at checkout, in order (author shares are split over them)
        });

        DB::table('orders')->orderBy('id')->lazyById()->each(function (object $order) {
            DB::table('order_items')->insert([
                'order_id' => $order->id, 'product_id' => $order->product_id, 'title' => $order->product_title,
                'price_cents' => $order->amount_cents, 'author_share_percent' => $order->author_share_percent,
                'store_photo_ids' => json_encode(DB::table('order_store_photo')->where('order_id', $order->id)->orderBy('store_photo_id')->pluck('store_photo_id')),
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn('author_share_percent');
            $table->timestamp('refunded_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('refunded_at');
            $table->unsignedTinyInteger('author_share_percent')->default(0)->after('currency');
            $table->foreignId('product_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
        Schema::dropIfExists('order_items');
    }
};
