<?php

namespace App\Models;

use Database\Factories\GeoGalleryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['title', 'description', 'scene', 'status'])]
class GeoGallery extends Model
{
    /** @use HasFactory<GeoGalleryFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_REJECTED = 'rejected';

    /** Landscapes for the viewer's place strip: resources/images/scenes/{scene}.svg. */
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_PUBLISHED, self::STATUS_REJECTED];

    /** Shown instead of the username on galleries made by an admin (the site's own galleries). */
    public const SITE_AUTHOR = 'Geo Galleries';

    public const SCENES = ['river', 'mountain', 'steppe', 'forest', 'beach', 'lake', 'canyon'];

    protected static function booted(): void
    {
        // Slug = title + id: unique without a lookup loop, and stable when the title changes later.
        static::created(function (GeoGallery $gallery) {
            $base = Str::limit(Str::slug($gallery->title), 140, '') ?: 'gallery';
            $gallery->forceFill(['slug' => "{$base}-{$gallery->id}"])->saveQuietly();
        });
        static::creating(fn (GeoGallery $gallery) => $gallery->slug ??= (string) Str::uuid());
        // Rows cascade in the database; the photo files live in one folder per gallery. Removed only once the
        // surrounding transaction commits (immediately when there is none), so a rollback never loses photos.
        static::deleted(fn (GeoGallery $gallery) => DB::afterCommit(function () use ($gallery) {
            Storage::disk('public')->deleteDirectory($gallery->storageDirectory());
            Storage::disk('local')->deleteDirectory($gallery->storageDirectory()); // private originals
        }));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class)->orderBy('position')->orderBy('id');
    }

    public function competitionEntries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class);
    }

    public function scopePublished(Builder $query): void
    {
        // Galleries of blocked accounts are hidden everywhere until an admin unblocks them.
        $query->where('status', self::STATUS_PUBLISHED)->whereHas('user', fn (Builder $user) => $user->whereNull('blocked_at'));
    }

    /** The public order everywhere (home page, viewer story): newest first, id breaks ties. */
    public function scopeStoryOrder(Builder $query): void
    {
        $query->published()->withCover()->latest()->latest('id');
    }

    public const STORY_PER_PAGE = 12;

    /** 0-based position of this gallery in storyOrder (one COUNT query, no loading of the others). */
    public function storyPosition(): int
    {
        return static::published()
            ->where(fn (Builder $query) => $query->where('created_at', '>', $this->created_at)
                ->orWhere(fn (Builder $tie) => $tie->where('created_at', $this->created_at)->where('id', '>', $this->id)))
            ->count();
    }

    /**
     * The galleries before and after this one in storyOrder, for the viewer's previous/next arrows (two indexed
     * single-row queries). Null at either end, and for unpublished galleries.
     *
     * @return array{prev: ?array{slug: string, title: string}, next: ?array{slug: string, title: string}}
     */
    public function storyNeighbours(): array
    {
        if (! $this->isPublished()) {
            return ['prev' => null, 'next' => null];
        }
        $newer = fn (Builder $query) => $query->where('created_at', '>', $this->created_at)
            ->orWhere(fn (Builder $tie) => $tie->where('created_at', $this->created_at)->where('id', '>', $this->id));
        $older = fn (Builder $query) => $query->where('created_at', '<', $this->created_at)
            ->orWhere(fn (Builder $tie) => $tie->where('created_at', $this->created_at)->where('id', '<', $this->id));
        $prev = static::published()->where($newer)->oldest()->oldest('id')->first(['slug', 'title']);
        $next = static::published()->where($older)->latest()->latest('id')->first(['slug', 'title']);
        $brief = fn (?self $gallery) => $gallery ? ['slug' => $gallery->slug, 'title' => $gallery->title] : null;

        return ['prev' => $brief($prev), 'next' => $brief($next)];
    }

    /** One slide of the viewer's story carousel. */
    public function toStoryItem(?string $url = null): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'cover' => $this->coverUrl(),
            'image' => $this->coverLargeUrl(),
            'api' => route('api.galleries.show', $this),
            'url' => $url ?? route('galleries.show', $this),
        ];
    }

    public function authorName(): string
    {
        return $this->user->is_site ? __(self::SITE_AUTHOR) : $this->user->username;
    }

    /** Visible to everyone: published and the owner is not blocked (the single-gallery twin of scopePublished). */
    public function isPublic(): bool
    {
        return $this->isPublished() && ! $this->user->blocked_at;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function storageDirectory(): string
    {
        return "galleries/{$this->id}";
    }

    /** Ready for review: at least one place, and every place has at least one photo. */
    public function isComplete(): bool
    {
        $places = $this->places()->withCount('images')->get();

        return $places->isNotEmpty() && $places->every(fn (Place $place) => $place->images_count > 0);
    }

    /**
     * An owner's change to a published gallery must be reviewed again before it is public.
     * Rejected galleries stay rejected until the owner resubmits (submit checks completeness).
     */
    public function markChangedBy(User $user): void
    {
        if (! $user->is_site && $this->status === self::STATUS_PUBLISHED) {
            $this->update(['status' => self::STATUS_PENDING]);
        }
    }

    /** Adds `cover_thumb` and `cover_path` (first photo of the first place) in the same query: listings stay one query. */
    public function scopeWithCover(Builder $query): void
    {
        $first = fn (string $column) => PlaceImage::select("place_images.{$column}")
            ->join('places', 'places.id', '=', 'place_images.place_id')
            ->whereColumn('places.geo_gallery_id', 'geo_galleries.id')
            ->orderBy('places.position')->orderBy('places.id')->orderBy('place_images.position')->orderBy('place_images.id')
            ->limit(1);
        $query->addSelect(['cover_thumb' => $first('thumb_path'), 'cover_path' => $first('path')]);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_thumb ? Storage::disk('public')->url($this->cover_thumb) : null;
    }

    public function coverLargeUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /** The shape the JS GeoViewer reads (API response and inline JSON on the gallery page). */
    public function toViewerArray(): array
    {
        $this->loadMissing(['user:id,username,is_site', 'places.images']);
        $venues = $this->venues()->visible()->orderBy('type')->orderBy('name')->get();

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'scene' => $this->scene,
            'author' => $this->authorName(),
            ...$this->storyNeighbours(),
            'url' => route('galleries.show', $this),
            'venues' => $venues->map(fn (Venue $venue) => $venue->toViewerArray())->all(),
            'places' => $this->places->map(fn (Place $place) => [
                'id' => $place->id,
                'name' => $place->name,
                'description' => $place->description,
                'lat' => $place->latitude,
                'lng' => $place->longitude,
                'altitude' => $place->altitude,
                'facts' => $place->facts ?? [],
                'images' => $place->images->map(fn (PlaceImage $image) => [
                    'url' => $image->url(),
                    'thumb' => $image->thumbUrl(),
                    'width' => $image->width,
                    'height' => $image->height,
                    'credit' => $image->credit,
                ])->all(),
            ])->all(),
        ];
    }
}
