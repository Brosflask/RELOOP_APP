<?php

namespace App\Services\Community;

use App\Enums\ActivitySharing;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\ActivityShare;
use App\Models\CommunityPost;
use App\Models\Listing;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Developer 1: what people put in the Community feed themselves, and their
 * consent for activity posts (share, skip, take back, sharing setting).
 */
class CommunityPostService
{
    public function __construct(
        private readonly CommunityFeed $feed,
        private readonly CommunityPhotos $photos,
        private readonly AuditService $audit,
    ) {}

    /** @param  array{body?:?string, listing_id?:?int}  $data */
    public function write(User $author, array $data, ?UploadedFile $photo = null): CommunityPost
    {
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '' && ! $photo) {
            throw new BusinessRuleException('Write something or add a photo.', 'body');
        }

        $listingId = null;
        if (! empty($data['listing_id'])) {
            $listingId = Listing::whereKey((int) $data['listing_id'])
                ->where('seller_id', $author->id)
                ->ofType(ListingType::FinishedProduct)
                ->where('status', ListingStatus::Active->value)
                ->value('id');
            if (! $listingId) {
                throw new BusinessRuleException('You can only tag your own products that are live on the marketplace.', 'listing_id');
            }
        }

        return CommunityPost::create([
            'user_id' => $author->id,
            'body' => $body === '' ? null : $body,
            'image_path' => $photo ? $this->photos->store($author, $photo, 'posts') : null,
            'listing_id' => $listingId,
        ]);
    }

    /** The author deletes their post, or an admin removes it (recorded in the audit log). */
    public function remove(CommunityPost $post, User $by): void
    {
        $byAdmin = $by->id !== $post->user_id;
        if ($byAdmin && ! $by->hasRole(RoleName::Admin)) {
            throw new BusinessRuleException('You can only delete your own posts.', 'post');
        }

        DB::transaction(function () use ($post, $by, $byAdmin) {
            if ($byAdmin) {
                $this->audit->record($by->id, 'community_post.removed_by_admin', $post, ['author_id' => $post->user_id]);
            }
            $path = $post->image_path;
            $post->delete();
            if ($path) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($path));
            }
        });
    }

    /** Share one of your activities in the feed, or keep it private (also used to take one back). */
    public function decide(User $owner, string $type, int $id, bool $share): void
    {
        if ($this->feed->ownerOf($type, $id) !== $owner->id) {
            throw new BusinessRuleException('You can only choose for your own activity.', 'id');
        }

        ActivityShare::updateOrCreate(
            ['subject_type' => $type, 'subject_id' => $id],
            ['user_id' => $owner->id, 'decision' => $share ? ActivityShare::SHARED : ActivityShare::SKIPPED],
        );
    }

    public function setSharing(User $user, ActivitySharing $sharing): void
    {
        $user->forceFill(['activity_sharing' => $sharing])->save();
    }
}
