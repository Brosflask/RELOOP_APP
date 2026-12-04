<?php

namespace App\Http\Controllers\Recycling;

use App\Enums\MaterialLotStatus;
use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\MaterialLot;
use App\Services\InventoryService;
use App\Services\Recycling\LotPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Developer 3. A user's own lots: produced (recyclers) or bought (artisans). */
class MaterialLotController extends Controller
{
    public function index(Request $request, InventoryService $inventory): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(MaterialLotStatus::class)],
            'material_type' => ['nullable', Rule::enum(MaterialType::class)],
            'q' => ['nullable', 'string', 'max:50'],
        ]);

        $lots = MaterialLot::ownedBy($request->user())
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['material_type'] ?? null, fn ($query, $materialType) => $query->where('material_type', $materialType))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('code', 'like', '%'.$search.'%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $available = $inventory->availableForLots($lots->pluck('id')->all());

        return Inertia::render('Inventory/Lots/Index', [
            'lots' => $lots->through(fn ($lot) => LotPresenter::row($lot, $available)),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'material_type' => $filters['material_type'] ?? null,
                'q' => $filters['q'] ?? null,
            ],
            'statuses' => array_map(fn ($status) => ['value' => $status->value, 'label' => $status->label()], MaterialLotStatus::cases()),
            'material_types' => MaterialType::options(),
        ]);
    }

    public function show(Request $request, MaterialLot $lot, InventoryService $inventory): Response
    {
        Gate::authorize('view', $lot);
        $lot->load(['processingRecord', 'parentLot', 'rawMaterialListingDetail.listing']);

        $history = $inventory->history($lot)->paginate(25)->withQueryString()
            ->through(fn (InventoryMovement $movement) => [
                'id' => $movement->id,
                'movement_type' => $movement->movement_type->value,
                'movement_label' => $movement->movement_type->label(),
                'quantity_change' => (string) $movement->quantity_change,
                'reserved_change' => (string) $movement->reserved_change,
                'unit' => $movement->unit,
                'note' => $movement->note,
                'order_id' => $movement->order_id,
                'created_at' => $movement->created_at->toIso8601String(),
            ]);

        $listing = $lot->rawMaterialListingDetail?->listing;

        return Inertia::render('Inventory/Lots/Show', [
            'lot' => LotPresenter::row($lot, [$lot->id => $inventory->availableQuantityForLot($lot)]) + [
                'processing_record' => $lot->processingRecord && $lot->processingRecord->recycler_id === $request->user()->id
                    ? $lot->processingRecord->only('id', 'reference') : null,
                'parent_lot_code' => $lot->parentLot?->code,
                'listing' => $listing ? ['id' => $listing->id, 'title' => $listing->title, 'status' => $listing->status->value] : null,
            ],
            'balances' => $inventory->balances($lot),
            'history' => $history,
            'can' => ['adjust' => $request->user()->can('adjust', $lot)],
        ]);
    }
}
