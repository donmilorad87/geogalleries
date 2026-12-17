<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A photo taken into the store: its own copy of the original (private disk) and of the preview (public disk),
        // so deleting the gallery or erasing the author's account never breaks what was sold.
        Schema::create('store_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_image_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120);
            $table->string('title', 160);
            $table->string('original_path');
            $table->string('preview_path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamps();
        });

        // One photo = a single-photo product; several = a bundle.
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_cents');
            $table->unsignedTinyInteger('author_share_percent');
            $table->boolean('active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('product_store_photo', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_photo_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['product_id', 'store_photo_id']);
        });

        // Orders keep a snapshot (title, price, currency): later product edits never change what was bought.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_title', 160);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3);
            $table->unsignedTinyInteger('author_share_percent');
            $table->string('gateway', 32);
            $table->string('gateway_reference')->nullable()->index();
            $table->string('status', 16)->default('pending')->index(); // pending → paid | failed | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // The photos an order bought (the download list), fixed at checkout.
        Schema::create('order_store_photo', function (Blueprint $table) {
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_photo_id')->constrained()->restrictOnDelete();
            $table->primary(['order_id', 'store_photo_id']);
        });

        // What Geo Galleries owes each author for a paid order; the admin marks it paid out.
        Schema::create('author_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3);
            $table->timestamp('paid_out_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_earnings');
        Schema::dropIfExists('order_store_photo');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_store_photo');
        Schema::dropIfExists('products');
        Schema::dropIfExists('store_photos');
    }
};
