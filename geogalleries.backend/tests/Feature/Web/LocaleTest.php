<?php

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_the_default(): void
    {
        $this->get('/login')->assertSee('Log in')->assertSee('lang="en"', false);
    }

    public function test_switching_to_serbian_is_remembered(): void
    {
        $this->from('/login')->post('/locale/sr')->assertRedirect('/login');

        $this->get('/login')->assertSee('lang="sr"', false)->assertSee('Prijava');
    }

    public function test_unknown_locales_are_rejected(): void
    {
        $this->post('/locale/xx')->assertNotFound();
    }
}
