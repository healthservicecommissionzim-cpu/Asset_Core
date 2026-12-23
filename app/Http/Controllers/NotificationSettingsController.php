<?php

namespace App\Http\Controllers;

use App\Services\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NotificationSettingsController extends Controller
{
    public function edit(Request $r)
    {
        return view('notifications.settings', ['user' => $r->user(), 'min' => config('sms.min_severity')]);
    }

    public function update(Request $r)
    {
        $v = $r->validate(['phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{7,20}$/']]);
        $sms = $r->boolean('notify_sms');
        if ($sms && blank($v['phone'] ?? null)) {
            throw ValidationException::withMessages(['phone' => 'Add a mobile number to receive SMS alerts.']);
        }

        $r->user()->update([
            'phone' => SmsSender::normalize($v['phone'] ?? null),
            'notify_email' => $r->boolean('notify_email'),
            'notify_sms' => $sms,
        ]);

        return back()->with('status', 'Notification settings saved.');
    }
}
