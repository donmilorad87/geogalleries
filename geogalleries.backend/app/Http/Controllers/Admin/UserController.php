<?php

namespace App\Http\Controllers\Admin;

use App\Gdpr\AccountAnonymiser;
use App\Http\Controllers\Controller;
use App\Http\Controllers\MapController;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Registered accounts: search, details, block, delete (the GDPR erase, same as a user deleting their account: the
 * row stays anonymised, see AccountAnonymiser) and restore an anonymised one.
 * Admins are separate accounts (Admin\AdminAccountController). The "Geo Galleries" site account is never blocked
 * or deleted: it owns the site's own galleries.
 */
class UserController extends Controller
{
    private const FILTERS = ['blocked', 'unverified'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', Rule::in(self::FILTERS)],
        ]);
        $like = isset($filters['q']) ? '%'.addcslashes($filters['q'], '%_\\').'%' : null;
        $users = User::query()->withCount('galleries')
            ->when($like, fn ($query) => $query->where(fn ($match) => $match->where('username', 'like', $like)->orWhere('email', 'like', $like)))
            ->when($filters['filter'] ?? null, fn ($query, $filter) => match ($filter) {
                'blocked' => $query->whereNotNull('blocked_at'),
                'unverified' => $query->whereNull('email_verified_at'),
            })
            ->latest()->latest('id')->paginate(30)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'filterOptions' => self::FILTERS]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->loadCount('votes'),
            'galleries' => $user->galleries()->withCount('places')->latest()->get(),
        ]);
    }

    public function block(User $user): RedirectResponse
    {
        $this->refuseSiteAccount($user);
        $user->forceFill(['blocked_at' => now()])->save();
        MapController::forgetCache(); // their places leave the big map now, not in 5 minutes

        return back()->with('status', __(':name is blocked.', ['name' => $user->username]));
    }

    public function unblock(User $user): RedirectResponse
    {
        $user->forceFill(['blocked_at' => null])->save();
        MapController::forgetCache();

        return back()->with('status', __(':name is unblocked.', ['name' => $user->username]));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->refuseSiteAccount($user);
        abort_if($user->anonymised_at !== null, 422, __('This account is already anonymised.'));
        Gdpr::erase($user); // galleries, photos and votes go with it; consent proof is anonymised
        MapController::forgetCache();

        return redirect()->route('admin.users.index')->with('status', __('Account deleted.'));
    }

    public function restore(User $user, AccountAnonymiser $anonymiser): RedirectResponse
    {
        abort_if($user->anonymised_at === null, 404);
        $anonymiser->restore($user);

        return redirect()->route('admin.users.show', $user)->with('status', __(':name is restored. They set a new password with "Forgot password".', ['name' => $user->username]));
    }

    private function refuseSiteAccount(User $user): void
    {
        abort_if($user->is_site, 422, __('The Geo Galleries account owns the site\'s galleries and cannot be blocked or deleted.'));
    }
}
