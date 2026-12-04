<?php

namespace App\Services\Community;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\RoleName;
use App\Enums\StoryBackground;
use App\Enums\StoryFont;
use App\Enums\StoryKind;
use App\Enums\StoryReactionType;
use App\Exceptions\BusinessRuleException;
use App\Models\Listing;
use App\Models\Story;
use App\Models\StoryReaction;
use App\Models\StoryView;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Developer 1: sharing stories. Any signed-in person can share a text story
 * (words on a colour card they choose) or a photo story with a caption.
 * Sellers can tag one of their own live products. Stories last 24 hours.
 */
class StoryService
{
    /** Live stories one person may have at once, so the strip stays readable. */
    public const MAX_LIVE_PER_PERSON = 10;

    public function __construct(private readonly AuditService $audit, private readonly CommunityPhotos $photos) {}

    /**
     * @param  array{kind:string, body?:?string, background?:?string, font?:?string, caption?:?string, listing_id?:?int}  $data
     */
    public function share(User $author, array $data, ?UploadedFile $photo = null): Story
    {
        $kind = StoryKind::from($data['kind']);

        if (Story::where('user_id', $author->id)->live()->count() >= self::MAX_LIVE_PER_PERSON) {
            throw new BusinessRuleException('You already have '.self::MAX_LIVE_PER_PERSON.' stories showing. Delete one or wait until one expires.', 'kind');
        }

        $taggedListingId = $this->taggableListingId($author, $data['listing_id'] ?? null);

        if ($kind === StoryKind::Text) {
            $body = trim((string) ($data['body'] ?? ''));
            if ($body === '') {
                throw new BusinessRuleException('Write something for your story.', 'body');
            }

            return Story::create([
                'user_id' => $author->id,
                'kind' => $kind,
                'body' => $body,
                'background' => StoryBackground::tryFrom((string) ($data['background'] ?? '')) ?? StoryBackground::DEFAULT,
                'font' => StoryFont::tryFrom((string) ($data['font'] ?? '')) ?? StoryFont::Clean,
                'listing_id' => $taggedListingId,
                'expires_at' => now()->addHours(Story::LIFETIME_HOURS),
            ]);
        }

        if (! $photo) {
            throw new BusinessRuleException('Choose a photo for your story.', 'photo');
        }
        $path = $this->photos->store($author, $photo, 'stories');

        return Story::create([
            'user_id' => $author->id,
            'kind' => $kind,
            'image_path' => $path,
            'caption' => trim((string) ($data['caption'] ?? '')) ?: null,
            'listing_id' => $taggedListingId,
            'expires_at' => now()->addHours(Story::LIFETIME_HOURS),
        ]);
    }

    /** The author deletes their story, or an admin removes it (recorded in the audit log). */
    public function remove(Story $story, User $by): void
    {
        $byAdmin = $by->id !== $story->user_id;
        if ($byAdmin && ! $by->hasRole(RoleName::Admin)) {
            throw new BusinessRuleException('You can only delete your own stories.', 'story');
        }

        DB::transaction(function () use ($story, $by, $byAdmin) {
            if ($byAdmin) {
                $this->audit->record($by->id, 'story.removed_by_admin', $story, ['author_id' => $story->user_id, 'kind' => $story->kind->value]);
            }
            $path = $story->image_path;
            $story->delete();
            if ($path) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($path));
            }
        });
    }

    /** Remember that this person has seen the story (their own views are not counted). */
    public function markSeen(Story $story, User $viewer): void
    {
        if ($viewer->id !== $story->user_id) {
            StoryView::firstOrCreate(['story_id' => $story->id, 'user_id' => $viewer->id]);
        }
    }

    /** React to a story. Tapping the same reaction again takes it back. Returns the reaction now held. */
    public function react(Story $story, User $viewer, StoryReactionType $reaction): ?StoryReactionType
    {
        if ($viewer->id === $story->user_id) {
            throw new BusinessRuleException('You cannot react to your own story.', 'reaction');
        }
        if (! $story->isLive()) {
            throw new BusinessRuleException('This story has expired.', 'reaction');
        }

        return DB::transaction(function () use ($story, $viewer, $reaction) {
            $existing = StoryReaction::where('story_id', $story->id)->where('user_id', $viewer->id)->lockForUpdate()->first();
            if ($existing?->reaction === $reaction) {
                $existing->delete();

                return null;
            }

            StoryReaction::updateOrCreate(['story_id' => $story->id, 'user_id' => $viewer->id], ['reaction' => $reaction]);
            $this->markSeen($story, $viewer);

            return $reaction;
        });
    }

    /** Sellers may tag one of their own live finished products. */
    private function taggableListingId(User $author, mixed $listingId): ?int
    {
        if (! $listingId) {
            return null;
        }

        $listing = Listing::whereKey((int) $listingId)
            ->where('seller_id', $author->id)
            ->ofType(ListingType::FinishedProduct)
            ->where('status', ListingStatus::Active->value)
            ->first();

        if (! $listing) {
            throw new BusinessRuleException('You can only tag your own products that are live on the marketplace.', 'listing_id');
        }

        return $listing->id;
    }
}
