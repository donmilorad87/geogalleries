<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the owner pages (dashboard, gallery/place/venue forms): a signed-in admin who is not signed in to the site works
 * as the "Geo Galleries" site account, for this request only — setUser() never writes the site login to the session.
 */
class ActAsSiteAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->guest() && Auth::guard('admin')->check()) {
            Auth::guard('web')->setUser(User::siteAccount());
        }
        Auth::shouldUse('web'); // owner pages: $request->user(), policies and views see the site user, never the Admin

        return $next($request);
    }
}
