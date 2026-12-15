<?php

namespace App\Http\Controllers;

use App\Models\{ApprovalRequest, Asset};
use App\Services\ApprovalService;
use DomainException;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function index(Request $r)
    {
        $rows = ApprovalRequest::with(['subject', 'requester', 'decider'])
            ->where('subject_type', 'asset')
            ->whereIn('subject_id', Asset::visibleTo($r->user())->select('assets.id'))
            ->latest()->paginate(25);

        return view('approvals.index', ['rows' => $rows]);
    }

    public function approve(Request $r, ApprovalRequest $approval, ApprovalService $svc)
    {
        return $this->decide($r, $approval, fn () => $svc->approve($approval, $r->user(), $r->input('note')), 'Approved.');
    }

    public function reject(Request $r, ApprovalRequest $approval, ApprovalService $svc)
    {
        return $this->decide($r, $approval, fn () => $svc->reject($approval, $r->user(), $r->input('note')), 'Rejected.');
    }

    private function decide(Request $r, ApprovalRequest $approval, \Closure $fn, string $ok)
    {
        abort_unless($r->user()->can('assets.approve'), 403);
        abort_unless($r->user()->can('view', $approval->subject), 403);
        try {
            $fn();
        } catch (DomainException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }
        return back()->with('status', $ok);
    }
}
