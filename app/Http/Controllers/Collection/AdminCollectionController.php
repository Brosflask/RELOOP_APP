<?php

namespace App\Http\Controllers\Collection;

use App\Enums\CollectionRecordStatus;
use App\Enums\CollectionStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Collection\AssignCollectorRequest;
use App\Http\Requests\Collection\ResolveDisputeRequest;
use App\Models\CollectionRecord;
use App\Models\CollectionRequest;
use App\Models\User;
use App\Services\Collection\CollectionPresenter;
use App\Services\CollectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Developer 2. Admin view of every pickup: assign collectors and settle weight disputes. */
class AdminCollectionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(CollectionStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $requests = CollectionRequest::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($conditions) => $conditions
                ->where('reference', 'like', "%{$search}%")->orWhere('area', 'like', "%{$search}%")->orWhere('pickup_address', 'like', "%{$search}%")))
            ->with(['items', 'household', 'collector'])
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (CollectionRequest $collectionRequest) => CollectionPresenter::request($collectionRequest));

        $counts = CollectionRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Admin/Collections/Index', [
            'requests' => $requests,
            'filters' => ['status' => $filters['status'] ?? '', 'search' => $filters['search'] ?? ''],
            'statuses' => CollectionStatus::options(),
            'counts' => collect(CollectionStatus::cases())->mapWithKeys(fn ($status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'collectors' => User::whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', RoleName::Collector->value))
                ->orderBy('name')->get(['id', 'name'])->map(fn ($collector) => ['value' => $collector->id, 'label' => $collector->name]),
            'disputes' => CollectionRecord::where('status', CollectionRecordStatus::Disputed->value)
                ->with(['collector', 'household'])->oldest('disputed_at')->limit(50)->get()
                ->map(fn ($record) => CollectionPresenter::record($record) + [
                    'collector_name' => $record->collector?->name,
                    'household_name' => $record->household?->name,
                ]),
        ]);
    }

    public function assign(AssignCollectorRequest $request, CollectionRequest $collectionRequest, CollectionService $collections): RedirectResponse
    {
        $collector = User::findOrFail($request->validated('collector_id'));
        $collections->assign($collectionRequest, $collector, $request->user());

        return back()->with('success', $collectionRequest->reference.' assigned to '.$collector->name.'.');
    }

    public function resolve(ResolveDisputeRequest $request, CollectionRecord $record, CollectionService $collections): RedirectResponse
    {
        $collections->resolveDispute($record, $request->validated('actual_weight_kg'), $request->validated('note'));

        return back()->with('success', 'Dispute on '.$record->reference.' resolved.');
    }
}
