<?php

namespace App\Gdpr;

use App\Models\Venue;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/** Restaurants and places to stay the user added (GDPR export + erasure; config/gdpr.php). */
class VenuesSource implements DataSource
{
    public function key(): string
    {
        return 'venues';
    }

    public function label(): string
    {
        return 'Places to eat and stay';
    }

    public function export(Model $user): iterable
    {
        return Venue::where('user_id', $user->getKey())->with('galleries:id,title')->get()->map(fn (Venue $venue) => [
            'type' => $venue->type,
            'name' => $venue->name,
            'description' => $venue->description,
            'address' => $venue->address,
            'latitude' => $venue->latitude,
            'longitude' => $venue->longitude,
            'phone' => $venue->phone,
            'website' => $venue->website,
            'status' => $venue->status,
            'galleries' => $venue->galleries->pluck('title')->all(),
            'created_at' => (string) $venue->created_at,
        ])->all();
    }

    /** Deleted through the model so the photo folder goes too, after the erase transaction commits (Venue::booted). */
    public function erase(Model $user): void
    {
        Venue::where('user_id', $user->getKey())->get()->each->delete();
    }
}
