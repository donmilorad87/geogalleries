<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Admin portal accounts: list, add, remove. An admin never removes themselves, so there is always one left. */
class AdminAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.admins.index', ['admins' => Admin::orderBy('username')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('admins')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admins')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
        Admin::create($data);

        return redirect()->route('admin.admins.index')->with('status', __(':name is now an admin.', ['name' => $data['username']]));
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        abort_if($request->user('admin')->is($admin), 422, __('You cannot do this to your own account.'));
        $admin->delete();

        return redirect()->route('admin.admins.index')->with('status', __(':name is no longer an admin.', ['name' => $admin->username]));
    }
}
