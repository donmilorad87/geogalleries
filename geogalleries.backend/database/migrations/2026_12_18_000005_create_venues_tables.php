<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Restaurants and places to stay, added by gallery owners and linked to their galleries; reviewed like galleries.
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16); // restaurant | hotel | motel | lodge
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('address', 200)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('image_path')->nullable();
            $table->string('thumb_path')->nullable();
            $table->string('status', 16)->default('pending')->index();
            // Paid listings, for later: when listing pricing is "paid", only venues paid until a future date show.
            $table->timestamp('paid_until')->nullable();
            $table->timestamps();
        });

        Schema::create('geo_gallery_venue', function (Blueprint $table) {
            $table->foreignId('geo_gallery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->primary(['geo_gallery_id', 'venue_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_gallery_venue');
        Schema::dropIfExists('venues');
    }
};
