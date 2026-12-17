<?php

use App\Http\Middleware\ActAsSiteAccount;
use App\Http\Middleware\LogOutBlockedUsers;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class, SecurityHeaders::class, LogOutBlockedUsers::class]);
        $middleware->alias(['site.actor' => ActAsSiteAccount::class]);
        // Before "auth" (which Laravel runs early by priority), or an admin would be sent to the site's login.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ActAsSiteAccount::class);
        // The admin portal has its own login: guests there go to it, and a signed-in admin skips it.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('adminportal', 'adminportal/*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('adminportal/*') ? route('admin.index') : route('dashboard'));
        // Requests arrive through a reverse proxy (Docker nginx locally; possibly the host's in production). Trust
        // X-Forwarded-For only from private-network proxies, so rate limits and logs see the real client and a
        // client talking to PHP directly cannot spoof its address.
        // Payment providers post here without a session; each request is verified by its signature instead.
        $middleware->validateCsrfTokens(except: ['payments/stripe/webhook', 'payments/nestpay/*']);
        $middleware->trustProxies(at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
