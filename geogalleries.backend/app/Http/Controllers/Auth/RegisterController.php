<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            ...Gdpr::registrationRules(), // terms + privacy, minimum age (required), marketing (optional)
        ]);

        // One transaction: an account never exists without its proof of the accepted terms/privacy versions (Art. 7).
        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create(array_intersect_key($data, array_flip(['username', 'email', 'password'])));
            Gdpr::recordRegistration($user, $request);

            return $user;
        });
        try {
            event(new Registered($user)); // e-mails the activation link (synchronously: no queue on shared hosting)
        } catch (Throwable $e) {
            report($e); // the account exists; the verify page has "send the link again"
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
