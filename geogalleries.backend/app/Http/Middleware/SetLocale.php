<?php

namespace App\Http\Middleware;

use App\Models\Language;
use App\Support\LocalizedRoutes;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * The language comes from the address when the page has translated words (/geo-galerije → sr) and is remembered in
 * the session for the other pages; otherwise from the session. Generated links then use that language's words.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $active = Language::active();
        $remembered = $request->session()->get('locale');
        $fromAddress = LocalizedRoutes::localeOf($request->route());
        // A language without its own words browses on the English addresses: those must not switch it to English.
        if ($fromAddress === LocalizedRoutes::FALLBACK && is_string($remembered) && isset($active[$remembered]) && LocalizedRoutes::words($remembered) === null) {
            $fromAddress = null;
        }

        $locale = $fromAddress ?? $remembered;
        if (is_string($locale) && isset($active[$locale])) {
            app()->setLocale($locale);
            if ($fromAddress !== null && $fromAddress !== $remembered) {
                $request->session()->put('locale', $fromAddress);
            }
        }
        URL::defaults(LocalizedRoutes::parameters(app()->getLocale()));
        if ($request->route()) {
            LocalizedRoutes::forgetWords($request->route());
        }

        return $next($request);
    }
}
