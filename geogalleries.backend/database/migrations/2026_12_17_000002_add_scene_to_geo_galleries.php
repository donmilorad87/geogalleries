<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geo_galleries', function (Blueprint $table) {
            // Landscape drawn behind the viewer's place strip (GeoGallery::SCENES).
            $table->string('scene', 16)->default('river')->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('geo_galleries', fn (Blueprint $table) => $table->dropColumn('scene'));
    }
};
