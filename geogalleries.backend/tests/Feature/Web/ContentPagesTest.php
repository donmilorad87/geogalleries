<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Faq;
use App\Models\User;
use BlazingSun\Gdpr\Models\Acceptance;
use BlazingSun\Gdpr\Models\Policy;
use Database\Seeders\LegalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Terms, privacy and cookie policy (versioned GDPR policies), the FAQ, and accepting the terms before a gallery. */
class ContentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_pages_are_published_once_by_the_seeder(): void
    {
        $this->seed(LegalSeeder::class);
        $this->seed(LegalSeeder::class); // safe to run again in production: nothing is republished

        foreach (['terms' => 'Terms and Conditions', 'privacy' => 'Privacy Policy', 'cookies' => 'Cookie Policy'] as $document => $title) {
            $this->assertSame(1, Policy::where('document', $document)->count());
            $this->get(route('gdpr.policy.show', $document))->assertOk()->assertSee($title);
        }
        $this->get('/')->assertSee(route('gdpr.policy.show', 'terms'))->assertSee(route('faq'));
    }

    public function test_a_gallery_needs_the_terms_accepted_and_the_acceptance_is_recorded(): void
    {
        $this->seed(LegalSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/galleries/create')->assertSee('name="accept_terms"', false)->assertSee(route('gdpr.policy.show', 'terms'));
        $this->actingAs($user)->post('/galleries', ['title' => 'No terms'])->assertSessionHasErrors('accept_terms');
        $this->assertSame(0, $user->galleries()->count());

        $this->actingAs($user)->post('/galleries', ['title' => 'With terms', 'accept_terms' => '1'])->assertRedirect();
        $this->assertSame(1, $user->galleries()->count());
        $this->assertTrue(Acceptance::where('user_id', $user->id)->where('document', 'terms')->where('version', Policy::current('terms')->version)->exists());
    }

    public function test_the_faq_shows_the_visitors_language_and_falls_back_to_english(): void
    {
        Faq::create(['locale' => 'en', 'question' => 'How do I add a gallery?', 'answer' => 'Register first.', 'position' => 1]);
        Faq::create(['locale' => 'sr', 'question' => 'Kako da dodam galeriju?', 'answer' => 'Prvo se registrujte.', 'position' => 1]);

        $this->get(route('faq'))->assertOk()->assertSee('How do I add a gallery?')->assertDontSee('Kako da dodam');
        $this->get('/cesta-pitanja')->assertSee('Kako da dodam galeriju?');
        $this->get('/questions-frequentes')->assertSee('How do I add a gallery?'); // no French entries yet
    }

    public function test_admins_manage_the_faq(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('admin.faqs.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($admin, 'admin')->post(route('admin.faqs.store'), ['locale' => 'sr', 'question' => 'Pitanje?', 'answer' => 'Odgovor.', 'position' => 2])
            ->assertRedirect(route('admin.faqs.index', ['locale' => 'sr']));
        $faq = Faq::firstOrFail();
        $this->actingAs($admin, 'admin')->get(route('admin.faqs.index', ['locale' => 'sr']))->assertOk()->assertSee('Pitanje?');
        $this->actingAs($admin, 'admin')->put(route('admin.faqs.update', $faq), ['locale' => 'sr', 'question' => 'Novo pitanje?', 'answer' => 'Novi odgovor.', 'position' => 1])->assertRedirect();
        $this->assertSame('Novo pitanje?', $faq->fresh()->question);
        $this->actingAs($admin, 'admin')->post(route('admin.faqs.store'), ['locale' => 'xx', 'question' => '', 'answer' => ''])
            ->assertSessionHasErrors(['locale', 'question', 'answer']);
        $this->actingAs($admin, 'admin')->delete(route('admin.faqs.destroy', $faq))->assertRedirect();
        $this->assertModelMissing($faq);

    }
}
