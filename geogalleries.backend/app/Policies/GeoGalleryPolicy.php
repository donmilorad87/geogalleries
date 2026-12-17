<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Owners and admins. An admin is either the portal account (guard "admin", e.g. previewing the review queue on the
 * site) or the "Geo Galleries" site account they work as on the owner pages (is_site).
 */
class GeoGalleryPolicy
{
    /** Published galleries are public; others only for their owner and admins — 404 so their existence is not leaked. */
    public function view(Admin|User|null $user, GeoGallery $gallery): Response
    {
        return $gallery->isPublic() || $this->manages($user, $gallery) || Auth::guard('admin')->check()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Owner or admin; 404 for others, like view(): an edit URL must not reveal that a draft exists. */
    public function update(Admin|User $user, GeoGallery $gallery): Response
    {
        return $this->manages($user, $gallery) ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(Admin|User $user, GeoGallery $gallery): Response
    {
        return $this->manages($user, $gallery) ? Response::allow() : Response::denyAsNotFound();
    }

    private function manages(Admin|User|null $user, GeoGallery $gallery): bool
    {
        return $user instanceof Admin || ($user instanceof User && ($user->id === $gallery->user_id || $user->is_site));
    }
}
