<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The first admin portal account (later ones are added at /adminportal/admins). Never a site user. */
class MakeAdmin extends Command
{
    protected $signature = 'geogalleries:admin {username} {email}
        {--password= : Password (else $GEOGALLERIES_ADMIN_PASSWORD, else asked)}
        {--if-none : Only when no admin exists yet (the deploy runs it on every release)}';

    protected $description = 'Create an admin portal account (signs in at /adminportal/login)';

    public function handle(): int
    {
        if ($this->option('if-none') && Admin::exists()) {
            $this->info('An admin already exists. Nothing was changed.');

            return self::SUCCESS;
        }
        // From the environment, the password never shows in the process list or the shell history.
        $password = $this->option('password') ?? (getenv('GEOGALLERIES_ADMIN_PASSWORD') ?: null) ?? $this->secret('Password');
        $validator = Validator::make(
            ['username' => $this->argument('username'), 'email' => $this->argument('email'), 'password' => $password],
            [
                'username' => ['required', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('admins')],
                'email' => ['required', 'email', 'max:255', Rule::unique('admins')],
                'password' => ['required', 'string', Password::defaults()],
            ],
        );
        if ($validator->fails()) {
            $this->error(implode(' ', $validator->errors()->all()).' Nothing was changed.');

            return self::FAILURE;
        }
        Admin::create($validator->validated());
        $this->info("{$this->argument('username')} is an admin.");

        return self::SUCCESS;
    }
}
