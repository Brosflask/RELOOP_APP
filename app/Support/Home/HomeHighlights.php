<?php

namespace App\Support\Home;

use App\Enums\ListingType;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use App\Services\Marketplace\ListingPresenter;

/**
 * Developer 1: small read-only summaries for the role home pages
 * (one "next step" card, a short to-do list, one community post).
 */
class HomeHighlights
{
    /**
     * Unread conversations for a user, grouped so a home shows one card
     * ("3 people asked about your tote bag") instead of a list.
     *
     * @return array{count:int, people:list<string>, people_count:int, listing_title:?string, same_listing:bool, conversation_id:?int}
     */
    public static function inbox(User $user): array
    {
        $unread = Conversation::query()
            ->where(fn ($query) => $query->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->whereHas('messages', fn ($query) => $query->whereNull('read_at')->where('sender_id', '!=', $user->id))
            ->with(['listing:id,title', 'buyer:id,name', 'seller:id,name'])
            ->orderByDesc('last_message_at')
            ->limit(20)
            ->get();

        $people = $unread
            ->map(fn (Conversation $conversation) => $conversation->buyer_id === $user->id ? $conversation->seller?->name : $conversation->buyer?->name)
            ->filter()
            ->unique()
            ->values();

        $first = $unread->first();

        return [
            'count' => $unread->count(),
            'people' => $people->take(3)->all(),
            'people_count' => $people->count(),
            'listing_title' => $first?->listing?->title,
            'same_listing' => $unread->pluck('listing_id')->unique()->count() === 1,
            'conversation_id' => $unread->count() === 1 ? $first->id : null,
        ];
    }

    /** The newest finished product on the marketplace, or null. */
    public static function newestProduct(): ?array
    {
        $listing = Listing::query()
            ->ofType(ListingType::FinishedProduct)
            ->active()
            ->with(['images', 'productDetail', 'seller:id,name'])
            ->latest('id')
            ->first();

        return $listing ? ListingPresenter::card($listing) : null;
    }
}
