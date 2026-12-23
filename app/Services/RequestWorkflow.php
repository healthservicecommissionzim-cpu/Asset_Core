<?php

namespace App\Services;

use App\Models\{Asset, ResourceRequest, User, Vendor};
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everyone requests -> Administration / Transport approve (from stock, or send to Procurement) ->
 * Procurement orders and registers what arrives -> the owners issue it to the requester.
 */
class RequestWorkflow
{
    public function __construct(private AlertService $alerts, private CustodyService $custody) {}

    public function submit(User $by, array $v): ResourceRequest
    {
        $req = ResourceRequest::create($v + ['requested_by' => $by->id, 'department_id' => $by->department_id]);
        $req->update(['reference' => sprintf('REQ-%s-%05d', now()->format('Y'), $req->id)]);

        $this->tell($this->approvers($req), $req, 'submitted', ucfirst($req->urgency) === 'Urgent' ? 'critical' : 'warning',
            "New request: {$req->title}", "{$by->name} asked for {$req->quantity} × {$req->title}. It needs your decision.");
        return $req;
    }

    public function approve(ResourceRequest $req, User $by, string $route, ?string $note): void
    {
        $this->expect($req, ['submitted'], 'Only a request waiting for approval can be approved.');
        $req->update(['status' => 'approved', 'route' => $route, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);

        $this->tell(collect([$req->requester]), $req, 'approved', 'info', "Request approved: {$req->title}",
            $route === 'stock' ? 'It will be issued from stock.' : 'It has been sent to Procurement to buy.');
        if ($route === 'procure') {
            $this->tell(User::permission('requests.procure')->get(), $req, 'to-procure', $req->urgency === 'urgent' ? 'critical' : 'warning',
                "To buy: {$req->quantity} × {$req->title}", "{$req->reference} was approved and needs to be ordered.");
        }
    }

    public function reject(ResourceRequest $req, User $by, string $note): void
    {
        $this->expect($req, ['submitted'], 'Only a request waiting for approval can be rejected.');
        $req->update(['status' => 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
        $this->tell(collect([$req->requester]), $req, 'rejected', 'info', "Request declined: {$req->title}", "Reason: {$note}");
    }

    public function order(ResourceRequest $req, User $by, array $v): void
    {
        $this->expect($req, ['approved'], 'Only an approved request can be ordered.');
        if ($req->route !== 'procure') {
            throw new DomainException('This request is being issued from stock, so there is nothing to order.');
        }
        $req->update([
            'status' => 'ordered', 'vendor_id' => Vendor::firstOrCreate(['name' => trim($v['vendor'])])->id, 'po_number' => $v['po_number'],
            'expected_at' => $v['expected_at'] ?? null, 'estimated_cost' => $v['estimated_cost'] ?? null, 'ordered_by' => $by->id, 'ordered_at' => now(),
        ]);
        $when = $req->expected_at ? ' Expected '.$req->expected_at->format('d M Y').'.' : '';
        $this->tell(collect([$req->requester]), $req, 'ordered', 'info', "Ordered: {$req->title}", "Purchase order {$req->po_number} was placed.{$when}");
    }

    /** Goods arrive: Procurement registers each item as an asset (one record per unit) linked to the request. */
    public function receive(ResourceRequest $req, User $by, array $v): int
    {
        $this->expect($req, ['ordered'], 'Only an ordered request can be received.');
        $serials = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($v['serials'] ?? '')))));
        if (count($serials) > $req->quantity) {
            throw new DomainException('You listed more serial numbers than the quantity requested.');
        }

        DB::transaction(function () use ($req, $by, $v, $serials) {
            for ($i = 0; $i < min($req->quantity, 500); $i++) {
                Asset::create([
                    'category_id' => $req->category_id, 'name' => $req->title, 'branch_id' => $v['branch_id'], 'department_id' => $req->department_id,
                    'location_id' => $v['location_id'] ?? null, 'vendor_id' => $req->vendor_id, 'serial_number' => $serials[$i] ?? null,
                    'purchase_date' => $v['purchase_date'], 'purchase_cost' => $v['unit_cost'], 'warranty_expiry' => $v['warranty_expiry'] ?? null,
                    'condition' => 'new', 'quantity' => 1, 'request_id' => $req->id, 'notes' => "Bought on PO {$req->po_number} for {$req->reference}",
                ]);
            }
            $req->update(['status' => 'received', 'received_by' => $by->id, 'received_at' => now()]);
        });

        $this->tell($this->approvers($req)->push($req->requester)->unique('id'), $req, 'received', 'info', "Arrived: {$req->title}",
            "{$req->quantity} × {$req->title} were received and registered. They are ready to be issued to {$req->requester->name}.");
        return min($req->quantity, 500);
    }

    /** @param array<int,int> $assetIds in-stock assets to hand to the requester */
    public function issue(ResourceRequest $req, User $by, array $assetIds): int
    {
        if (! (($req->status === 'approved' && $req->route === 'stock') || $req->status === 'received')) {
            throw new DomainException('This request is not ready to be issued.');
        }
        $assetIds = array_values(array_unique(array_map('intval', $assetIds)));
        if (! $assetIds) {
            throw new DomainException('Choose at least one item to issue.');
        }
        if (count($assetIds) > $req->remaining()) {
            throw new DomainException("Only {$req->remaining()} more item(s) are still to be issued.");
        }

        $done = 0;
        DB::transaction(function () use ($req, $by, $assetIds, &$done) {
            foreach ($assetIds as $id) {
                $asset = Asset::visibleTo($by)->where('category_id', $req->category_id)->where('status', 'in_stock')
                    ->where(fn ($q) => $q->whereNull('request_id')->orWhere('request_id', $req->id))->find($id);
                if (! $asset) {
                    throw new DomainException('One of the chosen items is not available (it may already be assigned, or is outside your categories).');
                }
                $this->custody->checkOut($asset, $req->requester, $by, null, null, "Issued for {$req->reference}");
                $asset->forceFill(['request_id' => $req->id])->save();
                $done++;
            }
            $total = $req->issued_count + $done;
            $req->update($total >= $req->quantity
                ? ['issued_count' => $total, 'status' => 'issued', 'issued_by' => $by->id, 'issued_at' => now()]
                : ['issued_count' => $total]);
        });

        $this->tell(collect([$req->requester]), $req, "issued:{$req->issued_count}", 'info', "Issued to you: {$req->title}",
            "{$done} item(s) were assigned to you. Please confirm receipt from the email or the item page.");
        return $done;
    }

    public function cancel(ResourceRequest $req): void
    {
        $this->expect($req, ['submitted', 'approved', 'ordered'], 'This request can no longer be cancelled.');
        $req->update(['status' => 'cancelled']);
    }

    // ----------------------------------------------------------------
    private function expect(ResourceRequest $req, array $statuses, string $message): void
    {
        if (! in_array($req->status, $statuses, true)) {
            throw new DomainException($message);
        }
    }

    /** People who can approve this request (not the requester). */
    public function approvers(ResourceRequest $req): Collection
    {
        return User::permission('requests.approve')->get()
            ->filter(fn (User $u) => $u->id !== $req->requested_by && ResourceRequest::visibleTo($u)->whereKey($req->id)->exists())->values();
    }

    private function tell(Collection $users, ResourceRequest $req, string $event, string $sev, string $title, string $body): void
    {
        if ($users->isNotEmpty()) {
            $this->alerts->notifyUsers($users, 'request', "request:{$req->id}:{$event}", $sev, $title, $body, route('requests.show', $req));
        }
    }
}
