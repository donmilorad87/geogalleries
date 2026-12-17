<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('place_images', function (Blueprint $table) {
            // Attribution for licensed photos, e.g. {"author":"…","license":"CC BY-SA 4.0","source":"https://commons…"}.
            $table->json('credit')->nullable()->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('place_images', fn (Blueprint $table) => $table->dropColumn('credit'));
    }
};
