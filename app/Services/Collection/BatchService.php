<?php

namespace App\Services\Collection;

use App\Enums\BatchStatus;
use App\Enums\CollectionRecordStatus;
use App\Enums\MaterialType;
use App\Enums\RoleName;
use App\Events\BatchReceived;
use App\Exceptions\BusinessRuleException;
use App\Models\BatchCollection;
use App\Models\BatchReceipt;
use App\Models\CollectionRecord;
use App\Models\MaterialBatch;
use App\Models\User;
use App\Notifications\BatchUpdated;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Developer 2. Collectors group confirmed collection records into batches and
 * send them to a recycler. Every method runs in a DB transaction with the rows
 * locked, so a record can never end up in two batches and totals always match.
 */
class BatchService
{
    /** @param  list<int>  $recordIds */
    public function create(User $collector, MaterialType $type, array $recordIds, ?string $notes = null): MaterialBatch
    {
        return DB::transaction(function () use ($collector, $type, $recordIds, $notes) {
            $batch = MaterialBatch::create([
                'collector_id' => $collector->id,
                'material_type' => $type,
                'status' => BatchStatus::Open,
                'total_weight_kg' => '0',
                'notes' => $notes,
            ]);
            $this->attach($batch, $collector, $recordIds);

            return $batch->refresh();
        });
    }

    /** @param  list<int>  $recordIds */
    public function addRecords(MaterialBatch $batch, User $collector, array $recordIds): MaterialBatch
    {
        return DB::transaction(function () use ($batch, $collector, $recordIds) {
            $batch = $this->lockOpen($batch, $collector);
            $this->attach($batch, $collector, $recordIds);

            return $batch->refresh();
        });
    }

    public function removeRecord(MaterialBatch $batch, User $collector, CollectionRecord $record): MaterialBatch
    {
        return DB::transaction(function () use ($batch, $collector, $record) {
            $batch = $this->lockOpen($batch, $collector);
            $deleted = BatchCollection::where('material_batch_id', $batch->id)->where('collection_record_id', $record->id)->delete();
            if ($deleted === 0) {
                throw new BusinessRuleException('That record is not in this batch.');
            }
            $this->recalculate($batch);

            return $batch->refresh();
        });
    }

    /**
     * Merge several open batches of one plastic type into a new, bigger batch.
     * The small batches keep their records (so the history stays exact) and point to the new one.
     *
     * @param  list<int>  $batchIds
     */
    public function consolidate(User $collector, array $batchIds, ?string $notes = null): MaterialBatch
    {
        return DB::transaction(function () use ($collector, $batchIds, $notes) {
            $batches = MaterialBatch::whereIn('id', $batchIds)->lockForUpdate()->orderBy('id')->get();
            if ($batches->count() < 2 || $batches->count() !== count(array_unique($batchIds))) {
                throw new BusinessRuleException('Choose at least two of your batches to merge.', 'batch_ids');
            }
            foreach ($batches as $batch) {
                if ($batch->collector_id !== $collector->id || $batch->status !== BatchStatus::Open) {
                    throw new BusinessRuleException('Only your own open batches can be merged ('.$batch->code.' is not).', 'batch_ids');
                }
            }
            if ($batches->pluck('material_type')->unique()->count() > 1) {
                throw new BusinessRuleException('All merged batches must be the same plastic type.', 'batch_ids');
            }

            $parent = MaterialBatch::create([
                'collector_id' => $collector->id,
                'material_type' => $batches->first()->material_type,
                'status' => BatchStatus::Open,
                'total_weight_kg' => '0',
                'notes' => $notes,
            ]);
            foreach ($batches as $batch) {
                $batch->update(['status' => BatchStatus::Consolidated, 'consolidated_into_id' => $parent->id]);
            }
            $this->recalculate($parent);

            return $parent->refresh();
        });
    }

    /** Send a batch to a recycler. After this it can't be changed. */
    public function dispatch(MaterialBatch $batch, User $collector, User $recycler, ?string $notes = null): MaterialBatch
    {
        if (! $recycler->hasRole(RoleName::Recycler)) {
            throw new BusinessRuleException('That user is not a recycling company.', 'recycler_id');
        }

        return DB::transaction(function () use ($batch, $collector, $recycler, $notes) {
            $batch = $this->lockOpen($batch, $collector);
            if (Money::toMilli((string) $batch->total_weight_kg) <= 0) {
                throw new BusinessRuleException('Add some collection records before sending this batch.');
            }
            $batch->update([
                'status' => BatchStatus::Dispatched,
                'recycler_id' => $recycler->id,
                'dispatched_at' => now(),
                'notes' => $notes ?? $batch->notes,
            ]);
            $recycler->notify(new BatchUpdated($batch, 'Batch on the way',
                $collector->name.' is sending you '.$batch->code.' ('.Money::quantity((string) $batch->total_weight_kg).' kg of '.$batch->material_type->label().').'));

            return $batch;
        });
    }

    /**
     * The recycler weighs the batch on arrival and confirms it. This writes the
     * batch_receipts row Developer 3's processing reads (ReceivedBatches).
     */
    public function receive(MaterialBatch $batch, User $recycler, string $receivedWeightKg, ?string $conditionNotes = null): BatchReceipt
    {
        return DB::transaction(function () use ($batch, $recycler, $receivedWeightKg, $conditionNotes) {
            $batch = $this->lockSentTo($batch, $recycler);
            $received = Money::toMilli($receivedWeightKg);
            if ($received <= 0) {
                throw new BusinessRuleException('Enter the weight you measured.', 'received_weight_kg');
            }
            $expected = Money::toMilli((string) $batch->total_weight_kg);

            $receipt = BatchReceipt::create([
                'material_batch_id' => $batch->id,
                'recycler_id' => $recycler->id,
                'expected_weight_kg' => Money::quantity($expected / 1000),
                'received_weight_kg' => Money::quantity($received / 1000),
                'weight_difference_kg' => Money::quantity(($received - $expected) / 1000),
                'received_at' => now(),
                'condition_notes' => $conditionNotes,
            ]);
            $batch->update(['status' => BatchStatus::Received, 'received_at' => now()]);

            $batch->collector?->notify(new BatchUpdated($batch, 'Batch received',
                $recycler->name.' received '.$batch->code.' and weighed '.$receipt->received_weight_kg.' kg.'));
            BatchReceived::dispatch($batch, $receipt);

            return $receipt;
        });
    }

    /** The recycler refuses the batch (wrong plastic, too dirty...). The collector can take it back. */
    public function reject(MaterialBatch $batch, User $recycler, string $reason): MaterialBatch
    {
        return DB::transaction(function () use ($batch, $recycler, $reason) {
            $batch = $this->lockSentTo($batch, $recycler);
            $batch->update(['status' => BatchStatus::Rejected, 'rejected_at' => now(), 'rejection_reason' => $reason]);
            $batch->collector?->notify(new BatchUpdated($batch, 'Batch rejected', $recycler->name.' rejected '.$batch->code.': '.$reason));

            return $batch;
        });
    }

    /** After a rejection the collector opens the batch again, to fix it or send it elsewhere. */
    public function reopen(MaterialBatch $batch, User $collector): MaterialBatch
    {
        return DB::transaction(function () use ($batch, $collector) {
            $batch = MaterialBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($batch->collector_id !== $collector->id) {
                throw new BusinessRuleException('This batch is not yours.');
            }
            if ($batch->status !== BatchStatus::Rejected) {
                throw new BusinessRuleException('Only a rejected batch can be opened again.');
            }
            $batch->update([
                'status' => BatchStatus::Open,
                'recycler_id' => null,
                'dispatched_at' => null,
                'notes' => trim(($batch->notes ? $batch->notes."\n" : '').'Rejected '.$batch->rejected_at?->toDateString().': '.$batch->rejection_reason),
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            return $batch;
        });
    }

    // ---------------------------------------------------------------------

    /** @param  list<int>  $recordIds */
    private function attach(MaterialBatch $batch, User $collector, array $recordIds): void
    {
        $recordIds = array_values(array_unique(array_map('intval', $recordIds)));
        if ($recordIds === []) {
            throw new BusinessRuleException('Choose at least one collection record.', 'record_ids');
        }

        $records = CollectionRecord::whereIn('id', $recordIds)->lockForUpdate()->get()->keyBy('id');
        $alreadyBatched = BatchCollection::whereIn('collection_record_id', $recordIds)->pluck('collection_record_id')->all();

        foreach ($recordIds as $id) {
            $record = $records->get($id);
            if (! $record || $record->collector_id !== $collector->id) {
                throw new BusinessRuleException('You can only batch your own collection records.', 'record_ids');
            }
            if ($record->material_type !== $batch->material_type) {
                throw new BusinessRuleException($record->reference.' is '.$record->material_type->label().', but this batch is '.$batch->material_type->label().'.', 'record_ids');
            }
            if ($record->status !== CollectionRecordStatus::Confirmed) {
                throw new BusinessRuleException($record->reference.' is not confirmed yet, so it can’t be batched.', 'record_ids');
            }
            if (in_array($id, $alreadyBatched, true)) {
                throw new BusinessRuleException($record->reference.' is already in a batch.', 'record_ids');
            }
            BatchCollection::create([
                'material_batch_id' => $batch->id,
                'collection_record_id' => $record->id,
                'weight_kg' => $record->actual_weight_kg,
            ]);
        }
        $this->recalculate($batch);
    }

    /** Total = its own records + any batches merged into it. */
    private function recalculate(MaterialBatch $batch): void
    {
        $own = BatchCollection::where('material_batch_id', $batch->id)->pluck('weight_kg');
        $children = MaterialBatch::where('consolidated_into_id', $batch->id)->pluck('total_weight_kg');
        $milli = $own->concat($children)->sum(fn ($weight) => Money::toMilli((string) $weight));
        $batch->update(['total_weight_kg' => Money::quantity($milli / 1000)]);
    }

    private function lockSentTo(MaterialBatch $batch, User $recycler): MaterialBatch
    {
        $batch = MaterialBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
        if ($batch->recycler_id !== $recycler->id) {
            throw new BusinessRuleException('This batch was not sent to you.');
        }
        if ($batch->status !== BatchStatus::Dispatched) {
            throw new BusinessRuleException('This batch is '.strtolower($batch->status->label()).', so it can’t be received or rejected now.');
        }

        return $batch;
    }

    private function lockOpen(MaterialBatch $batch, User $collector): MaterialBatch
    {
        $batch = MaterialBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
        if ($batch->collector_id !== $collector->id) {
            throw new BusinessRuleException('This batch is not yours.');
        }
        if (! $batch->status->isEditable()) {
            throw new BusinessRuleException('This batch is '.strtolower($batch->status->label()).', so it can’t be changed.');
        }

        return $batch;
    }
}
