<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Matches GeoGallery::scopeStoryOrder (status = published, newest first, id breaks ties) and storyPosition():
    // the home page, gallery page and story API read an index range instead of sorting every published row.
    public function up(): void
    {
        Schema::table('geo_galleries', fn (Blueprint $table) => $table->index(['status', 'created_at', 'id'], 'geo_galleries_story_order_index'));
    }

    public function down(): void
    {
        Schema::table('geo_galleries', fn (Blueprint $table) => $table->dropIndex('geo_galleries_story_order_index'));
    }
};
