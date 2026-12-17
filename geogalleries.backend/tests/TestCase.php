<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase wipes the database: never let it touch a development or production one.
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($database, '_test')) {
            $this->fail("Tests must run against a *_test database, not [{$database}].");
        }

        // No external HTTP calls: anything added later must be faked explicitly.
        Http::preventStrayRequests();
        $this->withoutVite(); // asset builds are not part of the PHP tests
        // The test database is separate but the filesystem is not: never let a test touch real uploads.
        Storage::fake('public');
        Storage::fake('local'); // private originals and store files
    }

    /**
     * actingAs($user) means the site (guard "web"). Laravel would use the current default guard, which an earlier
     * actingAs($admin, 'admin') or admin request switched to "admin" for the rest of the test.
     */
    public function be(Authenticatable $user, $guard = null)
    {
        return parent::be($user, $guard ?? 'web');
    }
}
