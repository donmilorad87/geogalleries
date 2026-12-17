<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The admin portal gets its own accounts. Every former admin user is copied into `admins` (same username, e-mail and
 * password hash, so the same credentials work on /adminportal/login). users.is_admin becomes users.is_site: those
 * accounts now only own the site's content ("by Geo Galleries") and can no longer sign in to the site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username', 32)->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $now = now();
        DB::table('users')->where('is_admin', true)->orderBy('id')->get(['username', 'email', 'password'])
            ->each(fn ($user) => DB::table('admins')->insert([
                'username' => $user->username, 'email' => $user->email, 'password' => $user->password,
                'created_at' => $now, 'updated_at' => $now,
            ]));

        Schema::table('users', fn (Blueprint $table) => $table->renameColumn('is_admin', 'is_site'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->renameColumn('is_site', 'is_admin'));
        Schema::dropIfExists('admins');
    }
};
