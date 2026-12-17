<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

#[Fillable(['username', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'anonymised_identity'])]
// is_site is deliberately not fillable: the "Geo Galleries" site account is made only by siteAccount() / the seeder.
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_site' => 'boolean',
            'blocked_at' => 'datetime',
            'anonymised_at' => 'datetime',
            'anonymised_identity' => 'encrypted:array',
        ];
    }

    /**
     * The site's own account: owns the galleries that read "by Geo Galleries". Nobody signs in to it; admins (guard
     * "admin") use the owner forms as this account (App\Http\Middleware\ActAsSiteAccount). The oldest one if several
     * former admins became site accounts; created on first use.
     */
    public static function siteAccount(): self
    {
        return static::where('is_site', true)->orderBy('id')->first() ?? tap(new static([
            'username' => 'geogalleries',
            'email' => 'site@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'geogalleries.invalid'),
            'password' => Str::password(40), // never used: login refuses site accounts
        ]), function (self $site) {
            $site->forceFill(['is_site' => true, 'email_verified_at' => now()])->save();
        });
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(GeoGallery::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
