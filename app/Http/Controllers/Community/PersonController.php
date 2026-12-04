<?php

namespace App\Http\Controllers\Community;

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\MaterialLot;
use App\Models\Order;
use App\Models\ProcessingRecord;
use App\Models\Review;
use App\Models\User;
use App\Services\Community\CommunityFeed;
use App\Services\Marketplace\ListingPresenter;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Developer 1: the public page of a maker (artisan) or recycler: who they are,
 * whether Reloop checked their ID, their impact and what they sell.
 * Households, collectors and buyers have no public page (privacy).
 */
class PersonController extends Controller
{
    private const PUBLIC_ROLES = [RoleName::Artisan, RoleName::Recycler];

    public function __invoke(User $user): Response
    {
        $role = collect(self::PUBLIC_ROLES)->first(fn (RoleName $publicRole) => $user->hasRole($publicRole));
        abort_if(! $role || $user->isSuspended(), 404);

        $user->load('profile');
        $reviews = Review::where('reviewee_id', $user->id)->where('is_hidden', false);
        $sales = Order::where('seller_id', $user->id)->where('status', OrderStatus::Completed->value)->count();
        $impactKg = $this->impactKg($user, $role);
        $verified = $user->isVerifiedFor($role);

        $listings = Listing::where('seller_id', $user->id)
            ->visibleTo(request()->user())
            ->whereIn('status', [ListingStatus::Active->value, ListingStatus::SoldOut->value])
            ->with(['images', 'productDetail', 'rawMaterialDetail'])
            ->latest('published_at')
            ->limit(24)
            ->get();

        return Inertia::render('Community/Person', [
            'person' => [
                'id' => $user->id,
                'name' => CommunityFeed::displayName($user),
                'avatar_url' => $user->avatarUrl(),
                'role' => $role->value,
                'role_label' => $role === RoleName::Artisan ? 'Maker' : 'Recycler',
                'place' => collect([$user->profile?->town, $user->profile?->region?->label()])->filter()->join(', ') ?: null,
                'bio' => $user->profile?->bio,
                'verified' => $verified,
                'member_since' => $user->created_at->toIso8601String(),
            ],
            'stats' => [
                'impact_kg' => Money::quantity($impactKg),
                'impact_label' => $role === RoleName::Artisan ? 'plastic reused' : 'plastic recycled',
                'listings' => $listings->where('status', ListingStatus::Active)->count(),
                'sales' => $sales,
                'rating' => ($avg = (clone $reviews)->avg('rating')) ? round((float) $avg, 1) : null,
                'reviews' => (clone $reviews)->count(),
            ],
            'badges' => [
                ['key' => 'verified', 'label' => 'ID checked', 'earned' => $verified],
                ['key' => 'first_sale', 'label' => 'First sale', 'earned' => $sales > 0],
                ['key' => 'traceable', 'label' => 'Traceable', 'earned' => $listings->isNotEmpty()],
                ['key' => 'fifty_kg', 'label' => '50 kg club', 'earned' => $impactKg >= 50],
            ],
            'listings' => $listings->map(fn (Listing $listing) => ListingPresenter::card($listing))->values(),
        ]);
    }

    /** Recyclers: kg processed. Makers: kg of recycled material they bought to work with. */
    private function impactKg(User $user, RoleName $role): float
    {
        if ($role === RoleName::Recycler) {
            return (float) ProcessingRecord::where('recycler_id', $user->id)->sum('input_weight_kg');
        }

        return (float) MaterialLot::ownedBy($user)->where('unit', 'kg')->sum('initial_quantity');
    }
}
