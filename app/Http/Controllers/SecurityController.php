<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function index()
    {
        return view('admin.security', [
            'require2fa' => (bool) Settings::get('require_2fa', false),
            'minLength' => (int) Settings::get('password_min_length', 8),
            'idle' => (int) Settings::get('idle_timeout_minutes', 60),
        ]);
    }

    public function update(Request $r)
    {
        $v = $r->validate([
            'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'idle_timeout_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
        ]);
        Settings::set('require_2fa', $r->boolean('require_2fa'));
        Settings::set('password_min_length', (int) $v['password_min_length']);
        Settings::set('idle_timeout_minutes', (int) $v['idle_timeout_minutes']);

        return back()->with('status', 'Security settings saved.');
    }
}
