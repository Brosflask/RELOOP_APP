<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Enums\RoleName;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Developer 3. */
class ListingPolicy
{
    /**
     * Live finished products are public. Recycled materials are only shown to
     * artisans and recyclers (404 for everyone else, so they never learn the
     * listing exists). Drafts and closed listings: only the seller and admins.
     */
    public function view(?User $user, Listing $listing): Response
    {
        if (! $listing->isVisibleTo($user)) {
            return Response::denyAsNotFound();
        }
        if (in_array($listing->status, [ListingStatus::Active, ListingStatus::SoldOut, ListingStatus::Paused], true)) {
            return Response::allow();
        }

        return $user !== null && ($user->id === $listing->seller_id || $user->hasRole(RoleName::Admin))
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function createRawMaterial(User $user): bool
    {
        return $user->hasRole('recycler');
    }

    public function createProduct(User $user): bool
    {
        return $user->hasRole('artisan');
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->seller_id;
    }
}
