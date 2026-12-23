<?php

namespace App\Http\Controllers;

use App\Models\AuditItem;
use Illuminate\Http\Request;

class AuditItemController extends Controller
{
    /** Finance / Audit flags a discrepancy on a submitted audit. */
    public function flag(Request $r, AuditItem $item)
    {
        abort_unless($r->user()->can('audits.flag'), 403);
        abort_if($item->session->isOpen(), 409, 'Flag discrepancies after the audit is submitted.');

        $v = $r->validate(['flag_note' => ['required', 'string', 'max:1000']]);
        $item->update(['flagged' => true, 'flag_note' => $v['flag_note'], 'flagged_by' => $r->user()->id]);

        return back()->with('status', 'Discrepancy flagged.');
    }
}
