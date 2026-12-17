<?php

namespace App\Gdpr;

use App\Models\AuthorEarning;
use App\Models\StorePhoto;
use App\Models\User;
use BlazingSun\Gdpr\Contracts\AccountDeleter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Last step of the GDPR erase (config gdpr.account_deleter): the account row stays, because orders and author earnings
 * must stay linked to it by law, but it is anonymised. The real identity (and the store credits it replaces) is kept
 * encrypted with the app key, so an admin can check who it was and restore() it.
 */
class AccountAnonymiser implements AccountDeleter
{
    public function delete(Model $user): void
    {
        assert($user instanceof User && ! $user->is_site && $user->anonymised_at === null);
        $photos = StorePhoto::where('author_id', $user->id);
        $earnings = AuthorEarning::where('author_id', $user->id);
        $identity = [
            'username' => $user->username, 'email' => $user->email, 'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'blocked_at' => $user->blocked_at?->toIso8601String(),
            'photo_credits' => $photos->pluck('author_name', 'id')->all(),
            'earning_names' => $earnings->pluck('author_name', 'id')->all(),
        ];
        $pseudonym = "deleted-{$user->id}";

        $photos->update(['author_name' => StoreSource::ANONYMOUS]); // public credit
        $earnings->update(['author_name' => $pseudonym]);           // admin payout list
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->forceFill([
            'username' => $pseudonym, 'email' => "{$pseudonym}@anonymised.invalid", 'email_verified_at' => null,
            'password' => Hash::make(Str::random(64)), 'remember_token' => null,
            'blocked_at' => now(), 'anonymised_at' => now(), 'anonymised_identity' => $identity,
        ])->save();
    }

    /** Puts the real identity back (the erased galleries, venues and votes stay erased). The user sets a new password. */
    public function restore(User $user): void
    {
        $identity = $user->anonymised_identity;
        assert($user->anonymised_at !== null && is_array($identity));
        $taken = User::whereKeyNot($user->id)->where(fn ($query) => $query->where('username', $identity['username'])->orWhere('email', $identity['email']))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['restore' => __('Another account uses this name or e-mail now, so this one cannot be restored.')]);
        }

        DB::transaction(function () use ($user, $identity) {
            foreach ($identity['photo_credits'] ?? [] as $id => $name) {
                StorePhoto::whereKey($id)->where('author_id', $user->id)->update(['author_name' => $name]);
            }
            foreach ($identity['earning_names'] ?? [] as $id => $name) {
                AuthorEarning::whereKey($id)->where('author_id', $user->id)->update(['author_name' => $name]);
            }
            $user->forceFill([
                'username' => $identity['username'], 'email' => $identity['email'], 'email_verified_at' => $identity['email_verified_at'],
                'blocked_at' => $identity['blocked_at'], 'anonymised_at' => null, 'anonymised_identity' => null,
            ])->save();
        });
    }
}
