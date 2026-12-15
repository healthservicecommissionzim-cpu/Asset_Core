<?php

namespace App\Http\Controllers;

use App\Models\{Asset, AssetAssignment};
use Illuminate\Http\Request;

class OverdueController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->can('assets.checkout'), 403);

        $rows = AssetAssignment::with(['asset', 'assignee', 'checkedOutBy'])
            ->whereNull('checked_in_at')->whereNotNull('due_at')->where('due_at', '<', now())
            ->whereIn('asset_id', Asset::visibleTo($r->user())->select('assets.id'))
            ->orderBy('due_at')->get();

        return view('overdue.index', compact('rows'));
    }
}
