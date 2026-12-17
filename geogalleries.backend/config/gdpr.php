<?php

use App\Gdpr\AccountAnonymiser;
use App\Gdpr\GalleriesSource;
use App\Gdpr\StoreSource;
use App\Gdpr\VenuesSource;
use App\Gdpr\VotesSource;

// This app's GDPR keys (bridge, layout, hidden columns); every other key comes from the package (blazingsun/laravel-gdpr config/gdpr.php).
return [
    // GDPR admin pages render inside the admin portal, the user/guest pages inside the site (layouts/gdpr.blade.php).
    'layout' => ['view' => 'layouts.gdpr', 'section' => 'content', 'title_section' => 'title'],
    // Laravel Cashier's Stripe customer columns: payment-provider ids, not the person's own data.
    'profile' => ['hidden' => ['stripe_id', 'pm_type', 'pm_last_four', 'trial_ends_at', 'anonymised_at', 'anonymised_identity']],

    // Erasure keeps the account as an anonymised row: orders and author earnings stay linked to it by law.
    'account_deleter' => AccountAnonymiser::class,

    // The package's admin pages are part of the admin portal: its own accounts and login (guard "admin").
    // (Top-level keys replace the package's, so every route key is repeated here.)
    'routes' => [
        'enabled' => true,
        'user_prefix' => 'privacy',
        'user_middleware' => ['web', 'auth'],
        'guest_prefix' => 'privacy-request',
        'guest_middleware' => ['web'],
        'policy_prefix' => 'legal',
        'admin_prefix' => 'adminportal/gdpr',
        'admin_middleware' => ['web', 'auth:admin', 'can:admin'],
        'consent_path' => 'gdpr/consent',
    ],

    'sources' => [
        GalleriesSource::class,
        VotesSource::class,
        VenuesSource::class,
        StoreSource::class,
    ],
];
