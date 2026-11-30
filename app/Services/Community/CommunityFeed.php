<?php

namespace App\Services\Community;

use App\Enums\CollectionRecordStatus;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Cheer;
use App\Models\CollectionRecord;
use App\Models\Listing;
use App\Models\ProcessingRecord;
use App\Models\User;
use App\Services\Marketplace\ListingPresenter;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Developer 1: the community feed, built only from real activity on Reloop:
 *  - pickup:     a household's plastic was collected and confirmed
 *  - recycling:  a recycler processed plastic into material
 *  - product:    a maker listed something made from recycled plastic
 *
 * Privacy: households appear by first name and area only, collectors by first name.
 * Businesses (recyclers, makers) appear by business name.
 */
class CommunityFeed
{
    /** Post types people can cheer. The id is a collection request, processing record or listing id. */
    public const SUBJECTS = ['pickup', 'recycling', 'product'];

    /** @return list<array<string, mixed>> newest first */
    public function latest(?User $viewer, int $limit = 30): array
    {
        $items = collect()
            ->concat($this->pickups($limit))
            ->concat($this->recycling($limit))
            ->concat($this->products($limit))
            ->sortByDesc('at')
            ->take($limit)
            ->values();

        return $this->withCheers($items, $viewer)->all();
    }

    /** Whether a post of this type and id exists (and may be cheered). */
    public function exists(string $type, int $id): bool
    {
        return match ($type) {
            'pickup' => CollectionRecord::where('collection_request_id', $id)->where('status', CollectionRecordStatus::Confirmed->value)->exists(),
            'recycling' => ProcessingRecord::whereKey($id)->exists(),
            'product' => Listing::whereKey($id)->ofType(ListingType::FinishedProduct)->whereIn('status', [ListingStatus::Active->value, ListingStatus::SoldOut->value])->exists(),
            default => false,
        };
    }

    public static function displayName(?User $user): ?string
    {
        return $user ? ($user->profile?->business_name ?: $user->name) : null;
    }

    public static function firstName(?User $user): ?string
    {
        return $user ? strtok(trim($user->name), ' ') : null;
    }

    private function pickups(int $limit): Collection
    {
        return CollectionRecord::query()
            ->where('status', CollectionRecordStatus::Confirmed->value)
            ->whereNotNull('collection_request_id')
            ->with(['household:id,name', 'collector:id,name', 'collectionRequest:id,area'])
            ->latest('confirmed_at')
            ->limit($limit * 3)
            ->get()
            ->groupBy('collection_request_id')
            ->map(function (Collection $records, $requestId) {
                $first = $records->first();
                $kg = $records->sum(fn ($r) => Money::toMilli((string) $r->actual_weight_kg)) / 1000;

                return [
                    'key' => "pickup-{$requestId}",
                    'type' => 'pickup',
                    'id' => (int) $requestId,
                    'at' => $records->max('confirmed_at')?->toIso8601String(),
                    // Households: no picture and no link in the public-ish feed (privacy).
                    'actor' => ['name' => self::firstName($first->household), 'subtitle' => $first->collectionRequest?->area, 'user_id' => null, 'avatar_url' => null],
                    'weight_kg' => Money::quantity($kg),
                    'materials' => $records->map(fn ($r) => ['label' => $r->material_type->label(), 'weight_kg' => (string) $r->actual_weight_kg])->values()->all(),
                    'collector' => self::firstName($first->collector),
                ];
            })
            ->values();
    }

    private function recycling(int $limit): Collection
    {
        return ProcessingRecord::query()
            ->with('recycler.profile')
            ->latest('processed_at')
            ->limit($limit)
            ->get()
            ->map(fn (ProcessingRecord $r) => [
                'key' => "recycling-{$r->id}",
                'type' => 'recycling',
                'id' => $r->id,
                'at' => $r->processed_at?->toIso8601String(),
                'actor' => ['name' => self::displayName($r->recycler), 'subtitle' => $r->recycler?->profile?->town, 'user_id' => $r->recycler_id, 'avatar_url' => $r->recycler?->avatarUrl()],
                'process_type' => $r->process_type,
                'input_kg' => Money::quantity((string) $r->input_weight_kg),
                'output_kg' => Money::quantity((string) $r->output_weight_kg),
            ]);
    }

    private function products(int $limit): Collection
    {
        return Listing::query()
            ->ofType(ListingType::FinishedProduct)
            ->whereIn('status', [ListingStatus::Active->value, ListingStatus::SoldOut->value])
            ->whereNotNull('published_at')
            ->with(['images', 'productDetail', 'seller.profile'])
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (Listing $l) => [
                'key' => "product-{$l->id}",
                'type' => 'product',
                'id' => $l->id,
                'at' => $l->published_at->toIso8601String(),
                'actor' => ['name' => self::displayName($l->seller), 'subtitle' => $l->seller?->profile?->town ?? $l->location, 'user_id' => $l->seller_id, 'avatar_url' => $l->seller?->avatarUrl()],
                'listing' => ListingPresenter::card($l),
            ]);
    }

    private function withCheers(Collection $items, ?User $viewer): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $counts = Cheer::query()
            ->where(function ($q) use ($items) {
                foreach ($items->groupBy('type') as $type => $group) {
                    $q->orWhere(fn ($q) => $q->where('subject_type', $type)->whereIn('subject_id', $group->pluck('id')));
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
