<?php

namespace Tests\Feature\Web;

use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    private function entry(Competition $competition, ?User $owner = null): CompetitionEntry
    {
        $gallery = GeoGallery::factory()->for($owner ?? User::factory()->create())->published()->withPlace()->create();

        return $competition->entries()->create(['geo_gallery_id' => $gallery->id, 'license' => '1']);
    }

    public function test_competitions_are_listed_publicly(): void
    {
        Competition::factory()->open()->create(['title' => 'Best river 2026']);

        $this->get('/competitions')->assertOk()->assertSee('Best river 2026');
    }

    public function test_owner_can_enter_a_published_gallery_once(): void
    {
        $owner = User::factory()->create();
        $competition = Competition::factory()->open()->create();
        $gallery = GeoGallery::factory()->for($owner)->published()->withPlace()->create();

        $this->actingAs($owner)->post(route('competitions.entries.store', $competition), ['geo_gallery_id' => $gallery->id, 'license' => '1'])
            ->assertRedirect(route('competitions.show', $competition));
        $this->actingAs($owner)->post(route('competitions.entries.store', $competition), ['geo_gallery_id' => $gallery->id, 'license' => '1'])
            ->assertSessionHasErrors('geo_gallery_id');

        $this->assertDatabaseCount('competition_entries', 1);
    }

    public function test_cannot_enter_someone_elses_or_an_unpublished_gallery_or_a_closed_competition(): void
    {
        $owner = User::factory()->create();
        $open = Competition::factory()->open()->create();
        $closed = Competition::factory()->closed()->create();
        $foreign = GeoGallery::factory()->published()->create();
        $draft = GeoGallery::factory()->for($owner)->create();
        $mine = GeoGallery::factory()->for($owner)->published()->create();

        $this->actingAs($owner)->post(route('competitions.entries.store', $open), ['geo_gallery_id' => $foreign->id, 'license' => '1'])->assertSessionHasErrors('geo_gallery_id');
        $this->actingAs($owner)->post(route('competitions.entries.store', $open), ['geo_gallery_id' => $draft->id, 'license' => '1'])->assertSessionHasErrors('geo_gallery_id');
        $this->actingAs($owner)->post(route('competitions.entries.store', $closed), ['geo_gallery_id' => $mine->id, 'license' => '1'])->assertForbidden();
        $this->assertDatabaseCount('competition_entries', 0);
    }

    public function test_a_logged_in_user_votes_once_per_competition(): void
    {
        $competition = Competition::factory()->open()->create();
        [$first, $second] = [$this->entry($competition), $this->entry($competition)];
        $voter = User::factory()->create();

        $this->actingAs($voter)->post(route('competitions.votes.store', $competition), ['entry_id' => $first->id])->assertSessionHasNoErrors();
        $this->actingAs($voter)->post(route('competitions.votes.store', $competition), ['entry_id' => $second->id])->assertSessionHasErrors('entry_id');

        $this->assertSame(1, $first->votes()->count());
        $this->assertSame(0, $second->votes()->count());
    }

    public function test_guests_cannot_vote(): void
    {
        $competition = Competition::factory()->open()->create();
        $entry = $this->entry($competition);

        $this->post(route('competitions.votes.store', $competition), ['entry_id' => $entry->id])->assertRedirect('/login');
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_no_voting_for_your_own_gallery_another_competitions_entry_or_outside_the_dates(): void
    {
        $owner = User::factory()->create();
        $competition = Competition::factory()->open()->create();
        $own = $this->entry($competition, $owner);
        $elsewhere = $this->entry(Competition::factory()->open()->create());
        $upcoming = Competition::factory()->upcoming()->create();
        $notYet = $this->entry($upcoming);

        $this->actingAs($owner)->post(route('competitions.votes.store', $competition), ['entry_id' => $own->id])->assertSessionHasErrors('entry_id');
        $this->actingAs($owner)->post(route('competitions.votes.store', $competition), ['entry_id' => $elsewhere->id])->assertSessionHasErrors('entry_id');
        $this->actingAs($owner)->post(route('competitions.votes.store', $upcoming), ['entry_id' => $notYet->id])->assertForbidden();
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_vote_counts_are_hidden_until_the_competition_closes(): void
    {
        $open = Competition::factory()->open()->create();
        $this->entry($open);
        $closed = Competition::factory()->closed()->create();
        $winner = $this->entry($closed);
        $winner->votes()->create(['competition_id' => $closed->id, 'user_id' => User::factory()->create()->id]);

        $this->get(route('competitions.show', $open))->assertOk()->assertViewHas('showResults', false);
        $this->get(route('competitions.show', $closed))->assertOk()->assertViewHas('showResults', true)
            ->assertViewHas('entries', fn ($entries) => $entries->first()->is($winner) && $entries->first()->votes_count === 1);
    }

    public function test_final_results_keep_entries_whose_gallery_went_back_to_review(): void
    {
        $closed = Competition::factory()->closed()->create();
        $winner = $this->entry($closed);
        $winner->gallery->update(['status' => GeoGallery::STATUS_PENDING]); // owner fixed a typo after the end

        $this->get(route('competitions.show', $closed))->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->contains($winner))
            ->assertDontSee(route('galleries.show', $winner->gallery), false); // listed, but not linked while under review
    }

    public function test_entries_whose_gallery_went_back_to_review_are_hidden(): void
    {
        $competition = Competition::factory()->open()->create();
        $entry = $this->entry($competition);
        $entry->gallery->update(['status' => GeoGallery::STATUS_PENDING]);

        $this->get(route('competitions.show', $competition))->assertViewHas('entries', fn ($entries) => $entries->isEmpty());
    }
}
