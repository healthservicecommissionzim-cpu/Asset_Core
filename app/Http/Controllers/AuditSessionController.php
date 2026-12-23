<?php

namespace App\Http\Controllers;

use App\Models\{Asset, AuditItem, AuditSession, Location};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditSessionController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->can('audits.view'), 403);
        $u = $r->user();
        $global = $u->hasAnyRole(['super-admin', 'accounts']);

        return view('audits.index', [
            'sessions' => AuditSession::visibleTo($u)->with(['location', 'starter'])->withCount(['items', 'items as found_count' => fn ($q) => $q->where('found', true)])->latest()->paginate(20),
            'locations' => $u->can('audits.run')
                ? Location::when(! $global && $u->branch_id, fn ($q) => $q->where('branch_id', $u->branch_id))->orderBy('name')->get() : collect(),
        ]);
    }

    /** Target of the room QR code: opens the room's open audit, or starts one. */
    public function start(Request $r, Location $location)
    {
        abort_unless($r->user()->can('audits.run'), 403);
        $this->ensureBranch($r, $location->branch_id);

        $session = AuditSession::where('location_id', $location->id)->where('status', 'open')->first()
            ?? DB::transaction(function () use ($location, $r) {
                $s = AuditSession::create(['location_id' => $location->id, 'branch_id' => $location->branch_id, 'started_by' => $r->user()->id]);

                $expected = Asset::whereIn('location_id', $this->locationIds($location))
                    ->where('status', '!=', 'retired')
                    ->where(fn ($q) => $q->whereNull('holder_type')->orWhere('holder_type', '!=', 'user')) // items with a person are not "in the room"
                    ->pluck('id');
                AuditItem::insert($expected->map(fn ($id) => ['audit_session_id' => $s->id, 'asset_id' => $id, 'created_at' => now(), 'updated_at' => now()])->all());
                return $s;
            });

        return redirect()->route('audits.show', $session);
    }

    public function show(Request $r, AuditSession $session)
    {
        $this->mayView($r, $session);
        $items = $session->items()->with('asset')->get()->groupBy(fn (AuditItem $i) => $i->result());
        $session->load(['location', 'starter', 'signer']);

        return view('audits.show', ['session' => $session, 'items' => $items]);
    }

    public function scan(Request $r, AuditSession $session)
    {
        $this->mayRun($r, $session);
        $tag = trim($r->validate(['asset_tag' => ['required', 'string', 'max:255']])['asset_tag']);
        $tag = basename(parse_url($tag, PHP_URL_PATH) ?: $tag);   // accepts a scanned QR URL or a plain tag

        $asset = Asset::where('asset_tag', $tag)->first();
        if (! $asset) {
            return $this->reply($r, 'unknown', "No asset with tag {$tag}.", 422);
        }

        $item = $session->items()->where('asset_id', $asset->id)->first();
        if ($item?->found) {
            return $this->reply($r, 'duplicate', "{$asset->asset_tag} was already scanned.");
        }

        $scan = ['found' => true, 'scanned_at' => now(), 'scanned_by' => $r->user()->id];
        if ($item) {
            $item->update($scan);
            return $this->reply($r, 'found', "{$asset->asset_tag} · {$asset->name} found.");
        }

        $session->items()->create($scan + ['asset_id' => $asset->id, 'expected' => false]);
        return $this->reply($r, 'unexpected', "{$asset->asset_tag} · {$asset->name} was found here but belongs to another location.");
    }

    public function submit(Request $r, AuditSession $session)
    {
        $this->mayRun($r, $session);
        $session->update(['status' => 'submitted', 'submitted_at' => now(), 'notes' => $r->input('notes')]);
        $signers = \App\Models\User::permission('audits.signoff')->get()
            ->filter(fn ($u) => $u->id !== $r->user()->id && AuditSession::visibleTo($u)->whereKey($session->id)->exists());
        app(\App\Services\AlertService::class)->notifyUsers($signers, 'audit_signoff', "audit:{$session->id}:submitted", 'warning', 'Room audit waiting for sign-off',
            "{$session->location->path} was audited by {$r->user()->name}.", route('audits.show', $session));

        return back()->with('status', 'Audit submitted. Items not scanned are recorded as missing.');
    }

    /** Branch sign-off (Department Head / manager). Maker-checker: not the person who ran the audit. */
    public function signoff(Request $r, AuditSession $session)
    {
        abort_unless($r->user()->can('audits.signoff'), 403);
        $this->mayView($r, $session);
        abort_unless($session->status === 'submitted', 409, 'Only a submitted audit can be signed off.');

        if ($session->started_by === $r->user()->id) {
            return back()->withErrors(['signoff' => 'Maker-checker: the person who ran the audit cannot sign it off.']);
        }
        $session->update(['status' => 'signed_off', 'signed_off_by' => $r->user()->id, 'signed_off_at' => now()]);
        return back()->with('status', 'Audit signed off.');
    }

    // ---- helpers ----
    private function locationIds(Location $l): array
    {
        $ids = $frontier = [$l->id];
        while ($frontier = Location::whereIn('parent_id', $frontier)->pluck('id')->all()) {
            $ids = array_merge($ids, $frontier);
        }
        return $ids;
    }

    private function ensureBranch(Request $r, int $branchId): void
    {
        $u = $r->user();
        abort_if(! $u->hasAnyRole(['super-admin', 'accounts']) && $u->branch_id && $u->branch_id !== $branchId, 403);
    }

    private function mayView(Request $r, AuditSession $s): void
    {
        abort_unless($r->user()->can('audits.view') && AuditSession::visibleTo($r->user())->whereKey($s->id)->exists(), 403);
    }

    private function mayRun(Request $r, AuditSession $s): void
    {
        abort_unless($r->user()->can('audits.run'), 403);
        $this->mayView($r, $s);
        abort_unless($s->isOpen(), 409, 'This audit is no longer open.');
    }

    private function reply(Request $r, string $result, string $message, int $code = 200)
    {
        if ($r->wantsJson()) {
            return response()->json(['result' => $result, 'message' => $message], $code);
        }
        return $code >= 400 ? back()->withErrors(['scan' => $message]) : back()->with('status', $message);
    }
}
