<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session of an account an admin has blocked, on its next request. */
class LogOutBlockedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->blocked_at) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => __('This account is blocked.')]);
        }

        return $next($request);
    }
}
