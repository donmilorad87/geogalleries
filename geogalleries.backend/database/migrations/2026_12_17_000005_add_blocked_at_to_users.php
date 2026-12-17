<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Set by an admin: the account cannot log in and its galleries are hidden until unblocked.
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('blocked_at')->nullable()->after('is_admin'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('blocked_at'));
    }
};
