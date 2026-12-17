<?php

namespace App\Services;

use App\Models\PlaceImage;
use App\Models\StorePhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Takes a gallery photo into the store. Only licensed photos qualify: from a gallery entered in a competition with the
 * photo licence accepted, or from the site's own (admin) galleries; and only uploads whose original was kept.
 * The store keeps its own copies, so the photo survives the gallery or the author's account being deleted.
 */
class StorePhotoImporter
{
    /** Photos the admin may take into the store, not taken yet. */
    public static function candidates(): Builder
    {
        return PlaceImage::query()->whereNotNull('original_path')->whereDoesntHave('storePhoto')
            ->whereHas('place.gallery', fn (Builder $gallery) => $gallery->where(fn (Builder $licensed) => $licensed
                ->whereHas('user', fn (Builder $user) => $user->where('is_site', true))
                ->orWhereHas('competitionEntries', fn (Builder $entry) => $entry->whereNotNull('license_accepted_at'))));
    }

    public function import(PlaceImage $image): StorePhoto
    {
        abort_unless(self::candidates()->whereKey($image->id)->exists(), 422, 'This photo is not licensed for the store.');
        $image->loadMissing('place.gallery.user');
        $gallery = $image->place->gallery;
        $name = StorePhoto::DIRECTORY.'/'.Str::uuid();
        $copies = [
            ['local', $image->original_path, "{$name}-original.jpg"],
            ['public', $image->path, "{$name}.webp"],
            ['public', $image->thumb_path, "{$name}-thumb.webp"],
        ];
        foreach ($copies as [$disk, $from, $to]) {
            if (! Storage::disk($disk)->copy($from, $to)) {
                throw new RuntimeException("Could not copy {$from} into the store.");
            }
        }
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get("{$name}-original.jpg")) ?: [$image->width, $image->height];

        return StorePhoto::create([
            'place_image_id' => $image->id,
            // The site's own photos have no author to pay (App\Support\AuthorShares).
            'author_id' => $gallery->user->is_site ? null : $gallery->user_id,
            'author_name' => $this->authorName($image),
            'title' => Str::limit("{$image->place->name} · {$gallery->title}", 160, ''),
            'original_path' => "{$name}-original.jpg",
            'preview_path' => "{$name}.webp",
            'thumb_path' => "{$name}-thumb.webp",
            'width' => $width,
            'height' => $height,
        ]);
    }

    /** A credited (e.g. Creative Commons) photo keeps its photographer and licence: its licence requires the credit. */
    private function authorName(PlaceImage $image): string
    {
        $author = trim((string) ($image->credit['author'] ?? ''));
        $license = trim((string) ($image->credit['license'] ?? ''));
        if ($author === '') {
            return $image->place->gallery->authorName();
        }

        return Str::limit($license === '' ? $author : "{$author} ({$license})", 120, ''); // store_photos.author_name is 120
    }
}
