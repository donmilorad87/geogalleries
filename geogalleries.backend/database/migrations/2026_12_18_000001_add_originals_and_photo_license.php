<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('place_images', function (Blueprint $table) {
            // Full-size JPEG on the private `local` disk (EXIF/GPS stripped), sold in the store; never public.
            // Null for photos uploaded before originals were kept.
            $table->string('original_path')->nullable()->after('thumb_path');
        });

        Schema::table('competition_entries', function (Blueprint $table) {
            // The owner accepted the photo licence (shared ownership, Geo Galleries may sell the photos).
            $table->timestamp('license_accepted_at')->nullable();
            $table->unsignedSmallInteger('license_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('competition_entries', fn (Blueprint $table) => $table->dropColumn(['license_accepted_at', 'license_version']));
        Schema::table('place_images', fn (Blueprint $table) => $table->dropColumn('original_path'));
    }
};
