<?php

namespace App\Http\Controllers\Community;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\ProcessingRecord;
use App\Services\Community\CommunityFeed;
use App\Services\Marketplace\ListingPresenter;
use App\Services\TraceabilityService;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Developer 1: a listing's journey told as tap-through stories, built from
 * Developer 2's traceability data. Public, like the marketplace; never shows
 * household names or addresses (TraceabilityService already hides them).
 */
class JourneyController extends Controller
{
    public function __invoke(Listing $listing, TraceabilityService $trace): Response
    {
        abort_unless(in_array($listing->status, [ListingStatus::Active, ListingStatus::SoldOut], true), 404);
        abort_unless($listing->isVisibleTo(request()->user()), 404);
        $listing->load(['images', 'productDetail', 'rawMaterialDetail', 'seller.profile', 'productMaterials']);

        $traces = $trace->forListing($listing);

        return Inertia::render('Community/Journey', [
            'listing' => ListingPresenter::card($listing),
            'maker' => ['id' => $listing->seller_id, 'name' => CommunityFeed::displayName($listing->seller), 'town' => $listing->seller?->profile?->town, 'avatar_url' => $listing->seller?->avatarUrl()],
            'steps' => $this->steps($listing, $traces[0] ?? null),
            'more_sources' => max(count($traces) - 1, 0),
        ]);
    }

    /** @return list<array{kind:string, label:string, title:string, text:string, place:?string}> */
    private function steps(Listing $listing, ?array $trace): array
    {
        $steps = [];
        $collections = collect($trace['batches'] ?? [])->pluck('collections');
        $areas = $collections->pluck('areas')->flatten()->unique()->values();
        $homes = $collections->sum('households');
        $collectedKg = $collections->sum(fn ($collection) => Money::toMilli((string) $collection['total_kg'])) / 1000;
        $collectors = collect($trace['batches'] ?? [])->pluck('collector')->filter()->unique()->values();
        $processing = $trace['processing'] ?? null;
        $place = $areas->isNotEmpty() ? $areas->join(', ', ' and ') : null;

        if ($collections->isNotEmpty() && $collectedKg > 0) {
            $steps[] = [
                'kind' => 'home',
                'label' => 'Sorted at home',
                'title' => $homes > 1 ? "{$homes} homes kept their plastic out of the bin" : 'A home kept its plastic out of the bin',
                'text' => $place ? "Plastic sorted by families in {$place}." : 'Plastic sorted by families and handed to a collector.',
                'place' => $place,
            ];
            $steps[] = [
                'kind' => 'pickup',
                'label' => 'Picked up',
                'title' => self::kg($collectedKg).' collected',
                'text' => $collectors->isNotEmpty()
                    ? $collectors->join(', ', ' and ').' weighed it, and the households confirmed the weight.'
                    : 'Weighed by a collector, and confirmed by the households.',
                'place' => $place,
            ];
        }

        if ($processing) {
            $steps[] = [
                'kind' => 'recycle',
                'label' => 'Recycled',
                'title' => self::kg($processing['input_weight_kg']).' became '.self::kg($processing['output_weight_kg']).' of clean material',
                'text' => $this->recyclerName($processing['reference']).' did the '.strtolower((string) $processing['process_type']).'.',
                'place' => null,
            ];
        }

        $maker = CommunityFeed::displayName($listing->seller);
        if ($listing->isRawMaterial()) {
            $steps[] = [
                'kind' => 'ready',
                'label' => 'Ready for makers',
                'title' => $listing->title,
                'text' => "Now for sale by {$maker}, ready to become something new.",
                'place' => $listing->location,
            ];
        } else {
            $used = $listing->productMaterials->firstWhere('material_lot_id', $trace['lot']['id'] ?? null);
            $steps[] = [
                'kind' => 'made',
                'label' => 'Made by hand',
                'title' => "{$maker} made {$listing->title}",
                'text' => $used ? 'Using '.($used->unit === 'kg' ? self::kg($used->quantity_used) : rtrim(rtrim(Money::quantity((string) $used->quantity_used), '0'), '.')." {$used->unit}").' of this recycled material.' : 'From recycled material.',
                'place' => $listing->seller?->profile?->town ?? $listing->location,
            ];
        }

        return $steps;
    }

    /** Business name of the recycler behind a processing record. */
    private function recyclerName(?string $reference): string
    {
        $record = $reference ? ProcessingRecord::where('reference', $reference)->with('recycler.profile')->first() : null;

        return CommunityFeed::displayName($record?->recycler) ?? 'A recycler';
    }

    /** 95.500 -> "95.5 kg", 88.000 -> "88 kg" */
    private static function kg(string|float|int $value): string
    {
        return rtrim(rtrim(Money::quantity((string) $value), '0'), '.').' kg';
    }
}
