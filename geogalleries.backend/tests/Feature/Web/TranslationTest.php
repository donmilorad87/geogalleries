<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Language;
use App\Models\User;
use App\Services\TranslationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_manage_languages(): void
    {
        $this->get('/adminportal/languages')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get('/adminportal/languages')->assertRedirect(route('admin.login'));
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/adminportal/languages')->assertOk()
            ->assertSee('Français')->assertSee('Español');
    }

    public function test_admin_adds_a_language_and_translates_terms(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->post('/adminportal/languages', ['code' => 'de', 'name' => 'Deutsch'])
            ->assertRedirect(route('admin.languages.edit', 'de'));
        $this->actingAs($admin, 'admin')->post('/adminportal/languages', ['code' => 'de', 'name' => 'Again'])->assertSessionHasErrors('code');
        $this->actingAs($admin, 'admin')->post('/adminportal/languages', ['code' => 'DE!', 'name' => 'Bad'])->assertSessionHasErrors('code');

        $this->actingAs($admin, 'admin')->put(route('admin.languages.update', 'de'), ['translations' => [
            sha1('Galleries') => 'Galerien',
            sha1('status.published') => 'Veröffentlicht',
            sha1('Map') => '', // left empty: falls back to English
        ]])->assertRedirect();

        app()->setLocale('de');
        $this->assertSame('Galerien', __('Galleries'));
        $this->assertSame('Veröffentlicht', __('status.published'));
        $this->assertSame('Map', __('Map'));
    }

    public function test_visitors_can_switch_to_any_active_language_only(): void
    {
        Language::create(['code' => 'it', 'name' => 'Italiano', 'is_active' => false]);

        $this->from('/login')->post('/locale/fr')->assertRedirect('/login');
        $this->get('/login')->assertSee('lang="fr"', false)->assertSee('Connexion');
        $this->post('/locale/it')->assertNotFound();
        $this->post('/locale/xx')->assertNotFound();
    }

    public function test_french_and_spanish_translate_every_term(): void
    {
        $catalog = app(TranslationCatalog::class)->terms();
        $this->assertGreaterThan(150, count($catalog));

        foreach (['fr', 'es'] as $locale) {
            $missing = collect($catalog)->keys()->reject(fn (string $key) => app(TranslationCatalog::class)->translationFor($locale, $key) !== null);
            $this->assertSame([], $missing->values()->all(), "{$locale} is missing translations");
        }
    }

    public function test_every_string_used_in_the_code_is_in_the_catalog(): void
    {
        $catalog = app(TranslationCatalog::class)->terms();
        $files = array_merge(glob(resource_path('views/**/*.blade.php')), glob(resource_path('views/*.blade.php')),
            glob(resource_path('views/*/*/*.blade.php')), glob(app_path('Http/Controllers/*.php')), glob(app_path('Http/Controllers/*/*.php')), glob(app_path('Services/*.php')));
        $used = [];
        foreach ($files as $file) {
            preg_match_all("/(?<![\\w>])(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", file_get_contents($file), $matches);
            $used = array_merge($used, array_map('stripslashes', $matches[1]));
        }
        $dynamic = '/^(status|competition|scene|users|order|venue)\.$/'; // __('status.'.$x) prefixes: their keys are listed from the group files

        $missing = array_values(array_filter(array_unique($used), fn ($key) => ! preg_match($dynamic, $key) && ! array_key_exists($key, $catalog)));
        $this->assertSame([], $missing);
    }
}
