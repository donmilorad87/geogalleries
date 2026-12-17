<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** GDPR erasure keeps the account row (payments stay linked by law); the real identity is kept encrypted for restore. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('anonymised_at')->nullable()->after('blocked_at');
            $table->text('anonymised_identity')->nullable()->after('anonymised_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['anonymised_at', 'anonymised_identity']);
        });
    }
};
