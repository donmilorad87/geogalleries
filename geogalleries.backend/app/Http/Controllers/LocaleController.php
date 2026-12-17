<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Support\LocalizedRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LocaleController extends Controller
{
    /** Remembers the language and reopens the page the visitor came from, at its address in that language. */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, Language::active()), 404);
        $request->session()->put('locale', $locale);

        $previous = url()->previous();
        if (parse_url($previous, PHP_URL_HOST) === $request->getHost()) {
            try {
                $route = Route::getRoutes()->match(Request::create($previous));
                $translated = LocalizedRoutes::urlFor($route, $locale);
                if ($translated !== null) {
                    $query = parse_url($previous, PHP_URL_QUERY);

                    return redirect()->to($translated.($query ? "?{$query}" : ''));
                }
            } catch (HttpException) {
                // the previous address is not a page of this site: fall back to it as it was
            }
        }

        return redirect()->to($previous);
    }
}
