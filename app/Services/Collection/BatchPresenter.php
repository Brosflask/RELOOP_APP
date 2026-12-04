<?php

namespace App\Services\Collection;

use App\Models\MaterialBatch;

/** Developer 2. The data batch pages receive (weights as strings). */
class BatchPresenter
{
    public static function batch(MaterialBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'code' => $batch->code,
            'material_type' => $batch->material_type->value,
            'material_label' => $batch->material_type->label(),
            'total_weight_kg' => (string) $batch->total_weight_kg,
            'status' => $batch->status->value,
            'status_label' => $batch->status->label(),
            'collector' => $batch->relationLoaded('collector') && $batch->collector ? ['id' => $batch->collector->id, 'name' => $batch->collector->name] : null,
            'recycler' => $batch->relationLoaded('recycler') && $batch->recycler ? ['id' => $batch->recycler->id, 'name' => $batch->recycler->name] : null,
            'consolidated_into' => $batch->relationLoaded('consolidatedInto') && $batch->consolidatedInto
                ? ['id' => $batch->consolidatedInto->id, 'code' => $batch->consolidatedInto->code] : null,
            'records_count' => $batch->batch_collections_count ?? null,
            'notes' => $batch->notes,
            'dispatched_at' => $batch->dispatched_at?->toIso8601String(),
            'received_at' => $batch->received_at?->toIso8601String(),
            'rejected_at' => $batch->rejected_at?->toIso8601String(),
            'rejection_reason' => $batch->rejection_reason,
            'created_at' => $batch->created_at->toIso8601String(),
        ];
    }
}
