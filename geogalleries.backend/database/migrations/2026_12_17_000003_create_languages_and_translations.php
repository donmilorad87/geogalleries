<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->string('code', 10)->primary(); // e.g. "fr", "pt-BR"
            $table->string('name', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Admin-entered translations; they override lang/*.json and lang/{locale}/*.php.
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->string('group', 32); // "*" for JSON strings (key = English text), else the file group, e.g. "status"
            $table->text('key');
            $table->char('key_hash', 40); // sha1 of the full key: long English keys cannot be indexed directly
            $table->text('value');
            $table->timestamps();
            $table->unique(['locale', 'key_hash']);
            $table->foreign('locale')->references('code')->on('languages')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $now = now();
        DB::table('languages')->insert([
            ['code' => 'en', 'name' => 'English', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'sr', 'name' => 'Srpski', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'fr', 'name' => 'Français', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'es', 'name' => 'Español', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        // fr/es/sr strings are lang files (lang/{fr,es,sr}.json + group files); rows here are admin edits only.
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
        Schema::dropIfExists('languages');
    }
};
