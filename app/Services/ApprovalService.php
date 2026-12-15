<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\ApprovalRequest;
use App\Models\Asset;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Maker-checker: high-risk actions are queued and applied only after a *different* authorised user approves. */
class ApprovalService
{
    public const TYPES = ['cost_edit', 'disposal', 'write_off', 'branch_transfer'];

    public function request(string $type, Model $subject, array $payload, ?string $reason = null): ApprovalRequest
    {
        abort_unless(in_array($type, self::TYPES, true), 422, 'Unknown approval type.');

        $req = ApprovalRequest::create([
            'type' => $type,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'payload' => $payload,
            'reason' => $reason,
            'requested_by' => auth()->id(),
        ]);

        $label = str_replace('_', ' ', $type);
        app(AlertService::class)->notifyPermission('assets.approve', $subject instanceof Asset ? $subject->getKey() : null, 'approval', "approval:{$req->id}", 'warning',
            "Approval needed: {$label}", ($subject->asset_tag ?? 'Request').": {$label} was requested and needs a second approver.", route('approvals.index'), [auth()->id()]);

        return $req;
    }

    public function approve(ApprovalRequest $req, User $checker, ?string $note = null): void
    {
        $this->guard($req, $checker);

        DB::transaction(function () use ($req, $checker, $note) {
            $this->apply($req);
            $req->update(['status' => 'approved', 'decided_by' => $checker->id, 'decided_at' => now(), 'decision_note' => $note]);
        });
    }

    public function reject(ApprovalRequest $req, User $checker, ?string $note = null): void
    {
        $this->guard($req, $checker);
        $req->update(['status' => 'rejected', 'decided_by' => $checker->id, 'decided_at' => now(), 'decision_note' => $note]);
    }

    private function guard(ApprovalRequest $req, User $checker): void
    {
        if ($req->status !== 'pending') {
            throw new DomainException('This request has already been decided.');
        }
        if ($req->requested_by === $checker->id) {
            throw new DomainException('Maker-checker: you cannot approve your own request.');
        }
    }

    private function apply(ApprovalRequest $req): void
    {
        /** @var Asset $asset */
        $asset = $req->subject;
        $p = $req->payload ?? [];

        match ($req->type) {
            'cost_edit' => $asset->update(['purchase_cost' => $p['purchase_cost']]),
            'disposal', 'write_off' => $asset->forceFill(['status' => AssetStatus::Retired, 'holder_type' => null, 'holder_id' => null])->save(),
            'branch_transfer' => $asset->update(['branch_id' => $p['branch_id'], 'location_id' => $p['location_id'] ?? null]),
        };
    }
}
