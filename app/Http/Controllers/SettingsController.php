<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\Request;

/** General system settings (the depreciation rules per category live on the same screen). */
class SettingsController extends Controller
{
    public function update(Request $r)
    {
        $v = $r->validate([
            'capitalisation_threshold' => ['required', 'numeric', 'min:0'],
            'alert_lead_days' => ['required', 'integer', 'min:1', 'max:365'],
            'sms_min_severity' => ['required', 'in:info,warning,critical'],
        ]);
        Settings::set('capitalisation_threshold', (float) $v['capitalisation_threshold']);
        Settings::set('alert_lead_days', (int) $v['alert_lead_days']);
        Settings::set('sms_min_severity', $v['sms_min_severity']);
        foreach (['approval_cost_edit', 'approval_disposal', 'approval_transfer'] as $k) {
            Settings::set($k, $r->boolean($k));
        }
        return back()->with('status', 'Settings saved.');
    }
}
