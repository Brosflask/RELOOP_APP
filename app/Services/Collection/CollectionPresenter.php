<?php

namespace App\Services\Collection;

use App\Models\CollectionRecord;
use App\Models\CollectionRequest;

/** Developer 2. Turns models into the plain arrays the React pages receive (weights as strings). */
class CollectionPresenter
{
    public static function request(CollectionRequest $collectionRequest): array
    {
        return [
            'id' => $collectionRequest->id,
            'reference' => $collectionRequest->reference,
            'status' => $collectionRequest->status->value,
            'status_label' => $collectionRequest->status->label(),
            'pickup_address' => $collectionRequest->pickup_address,
            'area' => $collectionRequest->area,
            'gps_address' => $collectionRequest->gps_address,
            'contact_phone' => $collectionRequest->contact_phone,
            'preferred_date' => $collectionRequest->preferred_date?->toDateString(),
            'preferred_time_slot' => $collectionRequest->preferred_time_slot,
            'estimated_weight_kg' => $collectionRequest->estimated_weight_kg !== null ? (string) $collectionRequest->estimated_weight_kg : null,
            'notes' => $collectionRequest->notes,
            'household' => $collectionRequest->relationLoaded('household') && $collectionRequest->household ? ['id' => $collectionRequest->household->id, 'name' => $collectionRequest->household->name] : null,
            'collector' => $collectionRequest->relationLoaded('collector') && $collectionRequest->collector ? ['id' => $collectionRequest->collector->id, 'name' => $collectionRequest->collector->name] : null,
            'items' => $collectionRequest->relationLoaded('items') ? $collectionRequest->items->map(fn ($item) => [
                'material_type' => $item->material_type->value,
                'material_label' => $item->material_type->label(),
                'estimated_weight_kg' => $item->estimated_weight_kg !== null ? (string) $item->estimated_weight_kg : null,
            ])->values() : [],
            'assigned_at' => $collectionRequest->assigned_at?->toIso8601String(),
            'started_at' => $collectionRequest->started_at?->toIso8601String(),
            'completed_at' => $collectionRequest->completed_at?->toIso8601String(),
            'cancelled_at' => $collectionRequest->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $collectionRequest->cancellation_reason,
            'created_at' => $collectionRequest->created_at->toIso8601String(),
        ];
    }

    public static function record(CollectionRecord $record): array
    {
        return [
            'id' => $record->id,
            'reference' => $record->reference,
            'collection_request_id' => $record->collection_request_id,
            'material_type' => $record->material_type->value,
            'material_label' => $record->material_type->label(),
            'actual_weight_kg' => (string) $record->actual_weight_kg,
            'status' => $record->status->value,
            'status_label' => $record->status->label(),
            'collected_at' => $record->collected_at->toIso8601String(),
            'dispute_reason' => $record->dispute_reason,
            'notes' => $record->notes,
            'in_batch' => $record->relationLoaded('batchCollection') ? $record->batchCollection !== null : null,
        ];
    }
}
