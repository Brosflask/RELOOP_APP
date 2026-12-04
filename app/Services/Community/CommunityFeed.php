<?php

namespace App\Services\Community;

use App\Enums\ActivitySharing;
use App\Enums\CollectionRecordStatus;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\RoleName;
use App\Models\ActivityShare;
use App\Models\Cheer;
use App\Models\CollectionRecord;
use App\Models\CommunityPost;
use App\Models\Listing;
use App\Models\ProcessingRecord;
use App\Models\User;
use App\Services\Marketplace\ListingPresenter;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Developer 1: the community feed.
 *  - pickup:     a household's plastic was collected and confirmed
 *  - recycling:  a recycler processed plastic into material
 *  - product:    a maker listed something made from recycled plastic
 *  - post:       something a person wrote themselves
 *
 * Consent: activity (pickup, recycling, product) only appears when its owner
 * agreed, by tapping Share on it or by choosing "post automatically"
 * (users.activity_sharing). The default asks each time; "never" hides all.
 *
 * Privacy: households appear by first name and area only, collectors by first name.
 * Businesses (recyclers, makers) appear by business name.
 */
class CommunityFeed
{
    /** Post types people can cheer. The id is a collection request, processing record or listing id. */
    public const SUBJECTS = ['pickup', 'recycling', 'product', 'post'];

    /** Activity types that need their owner's consent before they show. */
    public const ACTIVITY = ['pickup', 'recycling', 'product'];

    /** How far back "Share this?" cards reach. */
    public const PENDING_DAYS = 30;

    /** @return list<array<string, mixed>> newest first */
    public function latest(?User $viewer, int $limit = 30): array
    {
        // Fetch extra, because activity without consent is filtered out.
        $items = collect()
            ->concat($this->pickups($limit * 2))
            ->concat($this->recycling($limit * 2))
            ->concat($this->products($limit * 2))
            ->concat($this->posts($limit, $viewer))
            ->pipe(fn (Collection $candidates) => $this->onlyConsented($candidates))
            ->sortByDesc('at')
            ->take($limit)
            ->values();

        return $this->forViewer($this->withCheers($items, $viewer), $viewer)->all();
    }

    /**
     * The viewer's own recent activity that is waiting for Share or Skip
     * (only when their setting is "ask me each time").
     *
     * @return list<array<string, mixed>>
     */
    public function pendingFor(User $viewer, int $limit = 5): array
    {
        if (($viewer->activity_sharing ?? ActivitySharing::DEFAULT) !== ActivitySharing::Ask) {
            return [];
        }

        $since = now()->subDays(self::PENDING_DAYS);
        $mine = collect()
            ->concat($this->pickups($limit * 3, ownerId: $viewer->id, since: $since))
            ->concat($this->recycling($limit, ownerId: $viewer->id, since: $since))
            ->concat($this->products($limit, ownerId: $viewer->id, since: $since));

        $decided = $this->decisionsFor($mine);

        return $mine->reject(fn (array $item) => $decided->has($item['key']))
            ->sortByDesc('at')
            ->take($limit)
            ->map(fn (array $item) => collect($item)->except('owner_id')->all() + ['cheers' => 0, 'cheered' => false, 'is_mine' => true, 'pending' => true])
            ->values()
            ->all();
    }

    /** Whether a post of this type and id is in the feed right now (and may be cheered). */
    public function exists(string $type, int $id): bool
    {
        $item = $this->find($type, $id);

        return $item !== null && $this->onlyConsented(collect([$item]))->isNotEmpty();
    }

    /** Who an activity belongs to (the only person who may share or skip it), or null. */
    public function ownerOf(string $type, int $id): ?int
    {
        return in_array($type, self::ACTIVITY, true) ? ($this->find($type, $id)['owner_id'] ?? null) : null;
    }

    /** One item by type and id, before consent is checked. */
    private function find(string $type, int $id): ?array
    {
        return match ($type) {
            'pickup' => $this->pickups(1, onlyId: $id)->first(),
            'recycling' => $this->recycling(1, onlyId: $id)->first(),
            'product' => $this->products(1, onlyId: $id)->first(),
            'post' => $this->posts(1, null, onlyId: $id)->first(),
            default => null,
        };
    }

    /** Keep posts, and activity whose owner shared it or posts automatically. */
    private function onlyConsented(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $owners = User::whereIn('id', $items->pluck('owner_id')->unique())->get(['id', 'activity_sharing', 'suspended_at'])->keyBy('id');
        $decisions = $this->decisionsFor($items->whereIn('type', self::ACTIVITY));

        return $items->filter(function (array $item) use ($owners, $decisions) {
            $owner = $owners->get($item['owner_id']);
            if (! $owner || $owner->suspended_at !== null) {
                return false;
            }
            if ($item['type'] === 'post') {
                return true;
            }

            $sharing = $owner->activity_sharing ?? ActivitySharing::DEFAULT;
            $decision = $decisions->get($item['key']);

            return match (true) {
                $sharing === ActivitySharing::Never => false,
                $decision === ActivityShare::SHARED => true,
                $decision === ActivityShare::SKIPPED => false,
                default => $sharing === ActivitySharing::Automatic,
            };
        })->values();
    }

    /** "type-id" => shared|skipped for the given items. */
    private function decisionsFor(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return collect();
        }

        return ActivityShare::query()
            ->where(function ($query) use ($items) {
                foreach ($items->groupBy('type') as $type => $group) {
                    $query->orWhere(fn ($subjectMatch) => $subjectMatch->where('subject_type', $type)->whereIn('subject_id', $group->pluck('id')));
                }
            })
            ->get(['subject_type', 'subject_id', 'decision'])
            ->mapWithKeys(fn (ActivityShare $share) => ["{$share->subject_type}-{$share->subject_id}" => $share->decision]);
    }

    /** Mark the viewer's own items (so they can take them back) and hide owner ids. */
    private function forViewer(Collection $items, ?User $viewer): Collection
    {
        $isAdmin = (bool) $viewer?->hasRole(RoleName::Admin);

        return $items->map(fn (array $item) => collect($item)->except('owner_id')->all() + [
            'is_mine' => $viewer !== null && $item['owner_id'] === $viewer->id,
            'can_remove' => $isAdmin && $item['type'] === 'post',
        ]);
    }

    public static function displayName(?User $user): ?string
    {
        return $user ? ($user->profile?->business_name ?: $user->name) : null;
    }

    public static function firstName(?User $user): ?string
    {
        return $user ? strtok(trim($user->name), ' ') : null;
    }

    private function pickups(int $limit, ?int $ownerId = null, $since = null, ?int $onlyId = null): Collection
    {
        return CollectionRecord::query()
            ->where('status', CollectionRecordStatus::Confirmed->value)
            ->whereNotNull('collection_request_id')
            ->when($ownerId, fn ($query) => $query->where('household_id', $ownerId))
            ->when($since, fn ($query) => $query->where('confirmed_at', '>=', $since))
            ->when($onlyId, fn ($query) => $query->where('collection_request_id', $onlyId))
            ->with(['household:id,name', 'collector:id,name', 'collectionRequest:id,area'])
            ->latest('confirmed_at')
            ->limit($limit * 3)
            ->get()
            ->groupBy('collection_request_id')
            ->map(function (Collection $records, $requestId) {
                $first = $records->first();
                $kg = $records->sum(fn ($record) => Money::toMilli((string) $record->actual_weight_kg)) / 1000;

                return [
                    'key' => "pickup-{$requestId}",
                    'type' => 'pickup',
                    'id' => (int) $requestId,
                    'owner_id' => $first->household_id,
                    'at' => $records->max('confirmed_at')?->toIso8601String(),
                    // Households: no picture and no link in the public-ish feed (privacy).
                    'actor' => ['name' => self::firstName($first->household), 'subtitle' => $first->collectionRequest?->area, 'user_id' => null, 'avatar_url' => null],
                    'weight_kg' => Money::quantity($kg),
                    'materials' => $records->map(fn ($record) => ['label' => $record->material_type->label(), 'weight_kg' => (string) $record->actual_weight_kg])->values()->all(),
                    'collector' => self::firstName($first->collector),
                ];
            })
            ->values();
    }

    private function recycling(int $limit, ?int $ownerId = null, $since = null, ?int $onlyId = null): Collection
    {
        return ProcessingRecord::query()
            ->when($ownerId, fn ($query) => $query->where('recycler_id', $ownerId))
            ->when($since, fn ($query) => $query->where('processed_at', '>=', $since))
            ->when($onlyId, fn ($query) => $query->whereKey($onlyId))
            ->with('recycler.profile')
            ->latest('processed_at')
            ->limit($limit)
            ->get()
            ->map(fn (ProcessingRecord $processingRecord) => [
                'key' => "recycling-{$processingRecord->id}",
                'type' => 'recycling',
                'id' => $processingRecord->id,
                'owner_id' => $processingRecord->recycler_id,
                'at' => $processingRecord->processed_at?->toIso8601String(),
                'actor' => ['name' => self::displayName($processingRecord->recycler), 'subtitle' => $processingRecord->recycler?->profile?->town, 'user_id' => $processingRecord->recycler_id, 'avatar_url' => $processingRecord->recycler?->avatarUrl()],
                'process_type' => $processingRecord->process_type,
                'input_kg' => Money::quantity((string) $processingRecord->input_weight_kg),
                'output_kg' => Money::quantity((string) $processingRecord->output_weight_kg),
            ]);
    }

    private function products(int $limit, ?int $ownerId = null, $since = null, ?int $onlyId = null): Collection
    {
        return Listing::query()
            ->ofType(ListingType::FinishedProduct)
            ->when($ownerId, fn ($query) => $query->where('seller_id', $ownerId))
            ->when($since, fn ($query) => $query->where('published_at', '>=', $since))
            ->when($onlyId, fn ($query) => $query->whereKey($onlyId))
            ->whereIn('status', [ListingStatus::Active->value, ListingStatus::SoldOut->value])
            ->whereNotNull('published_at')
            ->with(['images', 'productDetail', 'seller.profile'])
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (Listing $listing) => [
                'key' => "product-{$listing->id}",
                'type' => 'product',
                'id' => $listing->id,
                'owner_id' => $listing->seller_id,
                'at' => $listing->published_at->toIso8601String(),
                'actor' => ['name' => self::displayName($listing->seller), 'subtitle' => $listing->seller?->profile?->town ?? $listing->location, 'user_id' => $listing->seller_id, 'avatar_url' => $listing->seller?->avatarUrl()],
                'listing' => ListingPresenter::card($listing),
            ]);
    }

    /** Posts people wrote. Authors are named like story authors (households by first name). */
    private function posts(int $limit, ?User $viewer, ?int $onlyId = null): Collection
    {
        return CommunityPost::query()
            ->when($onlyId, fn ($query) => $query->whereKey($onlyId))
            ->with(['user.profile', 'user.roles', 'listing.images', 'listing.productDetail'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (CommunityPost $post) => [
                'key' => "post-{$post->id}",
                'type' => 'post',
                'id' => $post->id,
                'owner_id' => $post->user_id,
                'at' => $post->created_at->toIso8601String(),
                'actor' => (function () use ($post) {
                    $author = StoryPresenter::author($post->user);

                    return ['name' => $author['name'], 'subtitle' => $author['badge'], 'user_id' => $author['public_page'] ? $post->user_id : null, 'avatar_url' => $author['avatar_url']];
                })(),
                'body' => $post->body,
                'image_url' => $post->imageUrl(),
                'listing' => $post->listing && $post->listing->isVisibleTo($viewer) ? ListingPresenter::card($post->listing) : null,
            ]);
    }

    private function withCheers(Collection $items, ?User $viewer): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $counts = Cheer::query()
            ->where(function ($query) use ($items) {
                foreach ($items->groupBy('type') as $type => $group) {
                    $query->orWhere(fn ($subjectMatch) => $subjectMatch->where('subject_type', $type)->whereIn('subject_id', $group->pluck('id')));
                }
            })
            ->selectRaw('subject_type, subject_id, COUNT(*) AS total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine', [$viewer?->id ?? 0])
            ->groupBy('subject_type', 'subject_id')
            ->get()
            ->keyBy(fn ($row) => "{$row->subject_type}-{$row->subject_id}");

        return $items->map(fn (array $item) => $item + [
            'cheers' => (int) ($counts[$item['key']]->total ?? 0),
            'cheered' => (bool) ($counts[$item['key']]->mine ?? false),
        ]);
    }
}
