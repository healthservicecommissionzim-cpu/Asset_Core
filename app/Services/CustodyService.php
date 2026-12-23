<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Mail\HandoverAcknowledgement;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\DataWipeCheck;
use App\Models\Location;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CustodyService
{
    /** Accessories (child assets in stock) travel with their parent. */
    public function checkOut(Asset $asset, Model $assignee, User $by, ?Carbon $due = null, ?string $condition = null, ?string $notes = null, bool $withParent = false): AssetAssignment
    {
        return DB::transaction(function () use ($asset, $assignee, $by, $due, $condition, $notes, $withParent) {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($asset->status !== AssetStatus::InStock) {
                throw new DomainException("Asset {$asset->asset_tag} is '{$asset->status->label()}' and cannot be checked out.");
            }
            if ($assignee instanceof Asset && $assignee->is($asset)) {
                throw new DomainException('An asset cannot be assigned to itself.');
            }

            $assignment = AssetAssignment::create([
                'asset_id' => $asset->id,
                'assignee_type' => $assignee->getMorphClass(),
                'assignee_id' => $assignee->getKey(),
                'checked_out_by' => $by->id,
                'checked_out_at' => now(),
                'due_at' => $due,
                'condition_out' => $condition ?? $asset->condition,
                'notes' => $notes,
                'requires_ack' => $assignee instanceof User && ! $withParent,
            ]);

            $asset->forceFill([
                'status' => AssetStatus::Deployed,
                'holder_type' => $assignee->getMorphClass(),
                'holder_id' => $assignee->getKey(),
            ]);
            if ($assignee instanceof Location) {
                $asset->location_id = $assignee->id;
            }
            $asset->save();

            if (! $withParent) {
                foreach ($asset->children()->where('status', AssetStatus::InStock->value)->get() as $child) {
                    $this->checkOut($child, $assignee, $by, $due, null, "Checked out with {$asset->asset_tag}", true);
                }
                if ($assignee instanceof User && $assignee->email) {
                    Mail::to($assignee)->queue(new HandoverAcknowledgement($assignment));
                }
            }

            return $assignment;
        });
    }

    /**
     * Returning ICT equipment from an employee puts it In Maintenance with a pending
     * data-wipe checklist; it cannot go back to stock until the checklist is completed.
     */
    public function checkIn(Asset $asset, User $by, ?string $condition = null, ?string $notes = null, ?int $locationId = null): AssetAssignment
    {
        return DB::transaction(function () use ($asset, $by, $condition, $notes, $locationId) {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $open = $asset->openAssignment;

            if (! $open) {
                throw new DomainException("Asset {$asset->asset_tag} is not checked out.");
            }

            [$holderType, $holderId] = [$asset->holder_type, $asset->holder_id];
            $needsWipe = $holderType === 'user' && $asset->category->kind === 'ict' && ($asset->ict?->requires_wipe ?? false);

            $open->update([
                'checked_in_by' => $by->id,
                'checked_in_at' => now(),
                'condition_in' => $condition,
                'notes' => trim($open->notes."\n".$notes) ?: null,
            ]);

            $asset->forceFill([
                'status' => $needsWipe ? AssetStatus::InMaintenance : AssetStatus::InStock,
                'holder_type' => null,
                'holder_id' => null,
            ]);
            if ($condition) {
                $asset->condition = $condition;
            }
            if ($locationId) {
                $asset->location_id = $locationId;
            }
            $asset->save();

            if ($needsWipe) {
                DataWipeCheck::create(['asset_id' => $asset->id, 'assignment_id' => $open->id]);
            }

            foreach ($asset->children()->where('status', AssetStatus::Deployed->value)
                ->where('holder_type', $holderType)->where('holder_id', $holderId)->get() as $child) {
                $this->checkIn($child, $by, null, "Returned with {$asset->asset_tag}");
            }

            return $open;
        });
    }
}
