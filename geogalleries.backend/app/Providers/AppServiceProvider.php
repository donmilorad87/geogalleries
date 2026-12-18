<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use App\Services\DatabaseTranslationLoader;
use App\Services\TranslationCatalog;
use App\Support\LocalizedRoutes;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Only Cashier's Checkout charge is used; its webhook route would accept unsigned events when no secret is set.
        Cashier::ignoreRoutes();
        $this->app->singleton(TranslationCatalog::class);
        // Admin-entered translations (/adminportal/languages) override the lang files.
        $this->app->extend('translation.loader', fn ($files, $app) => new DatabaseTranslationLoader($files, $app->make(TranslationCatalog::class)));
    }

    public function boot(): void
    {
        // Links built outside a web request (console, mail, tests) use the default language's addresses.
        URL::defaults(LocalizedRoutes::parameters(config('app.locale')));
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers()->symbols());
        // Admin portal accounts (guard "admin"). The site account counts too, so the GDPR package never erases it as an
        // inactive account nor lets it be deleted (Gdpr::isAdmin) — nobody signs in to it, admins work as it.
        Gate::define('admin', fn (Admin|User $user) => $user instanceof Admin || $user->is_site);
        // Three limits: 10/min per account + IP (one person's typos never lock out others on a shared IP), 30/min per IP
        // across all accounts (one machine spraying many usernames) and 100/hour per account across all IPs (many machines
        // guessing one password; the price is that a flood can lock that account's login for up to an hour).
        RateLimiter::for('login', function (Request $request) {
            $login = $request->input('login');
            $account = is_string($login) ? Str::lower($login) : '';

            return [
                Limit::perMinute(10)->by('account|'.$account.'|'.$request->ip()),
                Limit::perMinute(30)->by('ip|'.$request->ip()),
                Limit::perHour(100)->by('account-all-ips|'.$account),
            ];
        });
    }
}
