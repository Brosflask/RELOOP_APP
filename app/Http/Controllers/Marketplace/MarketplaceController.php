<?php

namespace App\Http\Controllers\Marketplace;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Marketplace\StoreProductListingRequest;
use App\Models\Listing;
use App\Services\InventoryService;
use App\Services\Marketplace\ListingPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Developer 3. Public marketplace: browse, search, filter, listing page. */
class MarketplaceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', Rule::enum(ListingType::class)],
            'material_type' => ['nullable', Rule::enum(MaterialType::class)],
            'category' => ['nullable', Rule::in(StoreProductListingRequest::CATEGORIES)],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'location' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc'])],
        ]);

        // Finished products and recycled materials are separate shelves. Only
        // artisans and recyclers may open the materials shelf.
        $viewer = $request->user();
        $canSeeMaterials = (bool) $viewer?->canSeeRawMaterials();
        $shelf = $canSeeMaterials && ($filters['type'] ?? null) === ListingType::RawMaterial->value
            ? ListingType::RawMaterial
            : ListingType::FinishedProduct;
        $filters['type'] = $shelf->value;

        $listings = Listing::query()
            ->where('status', ListingStatus::Active->value)
            ->ofType($shelf)
            ->with(['images', 'rawMaterialDetail', 'productDetail', 'seller:id,name'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $query->where(fn ($textMatch) => $textMatch->where('title', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when($filters['material_type'] ?? null, fn ($query, $materialType) => $query->where(fn ($materialMatch) => $materialMatch
                ->whereHas('rawMaterialDetail', fn ($detail) => $detail->where('material_type', $materialType))
                ->orWhereHas('sourceLots', fn ($lot) => $lot->where('material_type', $materialType))))
            ->when($shelf === ListingType::FinishedProduct ? ($filters['category'] ?? null) : null, fn ($query, $category) => $query->whereHas('productDetail', fn ($detail) => $detail->where('product_category', $category)))
            ->when(isset($filters['min_price']), fn ($query) => $query->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('price', '<=', $filters['max_price']))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', 'like', '%'.$location.'%'))
            ->when(($filters['sort'] ?? 'newest') === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when(($filters['sort'] ?? 'newest') === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Listing $listing) => ListingPresenter::card($listing));

        return Inertia::render('Marketplace/Index', [
            'listings' => $listings,
            'filters' => array_merge(array_fill_keys(['q', 'type', 'material_type', 'category', 'min_price', 'max_price', 'location', 'sort'], null), $filters),
            'can_see_materials' => $canSeeMaterials,
            'material_types' => MaterialType::options(),
            'categories' => ListingPresenter::categoryOptions(),
        ]);
    }

    public function show(Request $request, Listing $listing, InventoryService $inventory): Response
    {
        Gate::authorize('view', $listing);
        $listing->load(['images', 'seller:id,name', 'rawMaterialDetail.materialLot.processingRecord', 'rawMaterialDetail.materialLot.parentLot.processingRecord',
            'productDetail', 'productMaterials.materialLot.processingRecord', 'productMaterials.materialLot.parentLot.processingRecord']);

        $user = $request->user();
        $isSeller = $user?->id === $listing->seller_id;
        $raw = $listing->isRawMaterial();

        return Inertia::render('Marketplace/Show', [
            'listing' => ListingPresenter::card($listing) + [
                'description' => $listing->description,
                'available_quantity' => $inventory->availableQuantity($listing),
                'minimum_order_quantity' => $raw && $listing->rawMaterialDetail?->minimum_order_quantity
                    ? (string) $listing->rawMaterialDetail->minimum_order_quantity : null,
                'product_condition' => $listing->productDetail?->product_condition,
                'images' => $listing->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url, 'alt_text' => $image->alt_text])->values(),
            ],
            'traceability' => $raw
                ? array_values(array_filter([$listing->rawMaterialDetail?->materialLot ? ListingPresenter::origin($listing->rawMaterialDetail->materialLot) : null]))
                : $listing->productMaterials->map(fn ($productMaterial) => ListingPresenter::origin($productMaterial->materialLot) + [
                    'quantity_used' => $productMaterial->quantity_used ? (string) $productMaterial->quantity_used : null,
                    'unit' => $productMaterial->unit,
                ])->values(),
            'can' => [
                'buy' => $user !== null && ! $isSeller && $listing->status === ListingStatus::Active,
                'message' => $user !== null && ! $isSeller,
                'edit' => $user?->can('update', $listing) ?? false,
            ],
        ]);
    }
}
