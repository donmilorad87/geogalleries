<?php

namespace App\Gdpr;

use App\Models\Vote;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/** Competition votes the user cast (GDPR export; config/gdpr.php). */
class VotesSource implements DataSource
{
    public function key(): string
    {
        return 'votes';
    }

    public function label(): string
    {
        return 'Votes';
    }

    public function export(Model $user): iterable
    {
        return Vote::where('votes.user_id', $user->getKey())
            ->join('competitions', 'competitions.id', '=', 'votes.competition_id')
            ->join('competition_entries', 'competition_entries.id', '=', 'votes.competition_entry_id')
            ->join('geo_galleries', 'geo_galleries.id', '=', 'competition_entries.geo_gallery_id')
            ->get(['competitions.title as competition', 'geo_galleries.title as gallery', 'votes.created_at'])
            ->map(fn ($row) => ['competition' => $row->competition, 'gallery' => $row->gallery, 'voted_at' => (string) $row->created_at])
            ->all();
    }

    public function erase(Model $user): void
    {
        // The account row stays (AccountAnonymiser), so the votes are deleted here, not by the cascade.
        Vote::where('user_id', $user->getKey())->delete();
    }
}
