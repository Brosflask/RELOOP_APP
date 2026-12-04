<?php

namespace App\Services\Community;

use App\Enums\RoleName;
use App\Enums\StoryKind;
use App\Enums\StoryReactionType;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use App\Services\Marketplace\ListingPresenter;
use Illuminate\Support\Collection;

/** Developer 1: shapes stories for the React pages (strip, viewer). */
class StoryPresenter
{
    /** Most people shown in the story strip. */
    public const STRIP_SIZE = 30;

    /**
     * People with live stories, for the strip on the Community page:
     * you first, then unseen stories (newest first), then ones already seen.
     *
     * @return list<array{author:array, count:int, has_unseen:bool, latest_at:string, is_me:bool}>
     */
    public static function strip(User $viewer): array
    {
        $stories = Story::live()
            ->whereHas('user', fn ($author) => $author->whereNull('suspended_at'))
            ->with(['user.profile', 'user.roles'])
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'created_at']);

        $seen = StoryView::where('user_id', $viewer->id)->whereIn('story_id', $stories->pluck('id'))->pluck('story_id')->flip();

        return $stories->groupBy('user_id')
            ->map(fn (Collection $authorStories) => [
                'author' => self::author($authorStories->first()->user),
                'count' => $authorStories->count(),
                'has_unseen' => $authorStories->contains(fn (Story $story) => $story->user_id !== $viewer->id && ! $seen->has($story->id)),
                'latest_at' => $authorStories->max('created_at')->toIso8601String(),
                'is_me' => $authorStories->first()->user_id === $viewer->id,
            ])
            ->sortBy(fn (array $entry) => [$entry['is_me'] ? 0 : 1, $entry['has_unseen'] ? 0 : 1, -strtotime($entry['latest_at'])])
            ->take(self::STRIP_SIZE)
            ->values()
            ->all();
    }

    /** One story for the full-screen viewer. Views and reaction counts only for the author and admins. */
    public static function story(Story $story, User $viewer, Collection $seenIds, Collection $myReactions): array
    {
        $isMine = $story->user_id === $viewer->id;
        $canSeeStats = $isMine || $viewer->hasRole(RoleName::Admin);

        return [
            'id' => $story->id,
            'kind' => $story->kind->value,
            'body' => $story->body,
            'background' => $story->kind === StoryKind::Text ? $story->background?->present() : null,
            'font' => $story->font?->value,
            'image_url' => $story->imageUrl(),
            'caption' => $story->caption,
            'listing' => $story->listing && $story->listing->isVisibleTo($viewer) ? ListingPresenter::card($story->listing) : null,
            'created_at' => $story->created_at->toIso8601String(),
            'expires_at' => $story->expires_at->toIso8601String(),
            'seen' => $isMine || $seenIds->has($story->id),
            'is_mine' => $isMine,
            'my_reaction' => $myReactions->get($story->id),
            'stats' => $canSeeStats ? [
                'views' => $story->views_count ?? $story->views()->count(),
                'reactions' => collect(StoryReactionType::cases())
                    ->map(fn (StoryReactionType $type) => ['value' => $type->value, 'emoji' => $type->emoji(), 'count' => $story->reactions->where('reaction', $type)->count()])
                    ->filter(fn (array $count) => $count['count'] > 0)->values()->all(),
            ] : null,
        ];
    }

    /** How a story author is named: sellers by business name, everyone else by first name. */
    public static function author(User $user): array
    {
        $isSeller = $user->hasAnyRole([RoleName::Artisan, RoleName::Recycler]);

        return [
            'id' => $user->id,
            'name' => $isSeller ? CommunityFeed::displayName($user) : CommunityFeed::firstName($user),
            'avatar_url' => $user->avatarUrl(),
            'badge' => match (true) {
                $user->hasRole(RoleName::Artisan) => 'Maker',
                $user->hasRole(RoleName::Recycler) => 'Recycler',
                $user->hasRole(RoleName::Collector) => 'Collector',
                $user->hasRole(RoleName::Admin) => 'Reloop team',
                default => null,
            },
            'public_page' => $isSeller,
        ];
    }
}
