<?php

namespace App\Http\Controllers;

use App\Models\AssetAssignment;
use Illuminate\Http\Request;

/** Digital handover sign-off via signed email link (+ typed signature). */
class HandoverController extends Controller
{
    private function guard(Request $r, AssetAssignment $a): void
    {
        abort_unless($a->assignee_type === 'user' && $a->assignee_id === $r->user()->id, 403);
    }

    public function show(Request $r, AssetAssignment $assignment)
    {
        $this->guard($r, $assignment);
        return view('handover.show', ['assignment' => $assignment->load('asset')]);
    }

    public function confirm(Request $r, AssetAssignment $assignment)
    {
        $this->guard($r, $assignment);
        abort_if($assignment->ack_at, 409, 'Already acknowledged.');

        $v = $r->validate(['signature' => ['required', 'string', 'max:120'], 'agree' => ['accepted']]);

        $assignment->update([
            'ack_at' => now(),
            'ack_method' => 'email_link',
            'ack_signature' => $v['signature'],
            'ack_ip' => $r->ip(),
        ]);

        return redirect()->route('assets.show', $assignment->asset_id)->with('status', 'Receipt confirmed. Thank you.');
    }
}
