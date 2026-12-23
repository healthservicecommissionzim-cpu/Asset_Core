<?php

namespace App\Http\Controllers;

use App\Notifications\TwoFactorCode;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    public function show(Request $r)
    {
        if (! Settings::get('require_2fa', false) || $r->session()->get('2fa_ok')) {
            return redirect()->route('dashboard');
        }
        if (! Cache::has($this->key($r))) {
            $this->issue($r);
        }
        return view('auth.two-factor');
    }

    public function verify(Request $r)
    {
        $r->validate(['code' => ['required', 'digits:6']]);
        $attemptsKey = $this->key($r).':attempts';

        if (Cache::get($attemptsKey, 0) >= 5) {
            Cache::forget($this->key($r));   // too many wrong guesses: that code is dead, a new one is needed
            return back()->withErrors(['code' => 'Too many wrong attempts. Request a new code.']);
        }

        $hash = Cache::get($this->key($r));
        if (! $hash || ! Hash::check($r->input('code'), $hash)) {
            Cache::put($attemptsKey, Cache::get($attemptsKey, 0) + 1, now()->addMinutes(10));
            return back()->withErrors(['code' => 'That code is not correct or has expired.']);
        }

        Cache::forget($this->key($r));
        Cache::forget($attemptsKey);
        $r->session()->put('2fa_ok', true);
        $r->session()->regenerate();
        
        // Set a flag for welcome modal on first page load
        $r->session()->flash('just_logged_in', true);
        
        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $r)
    {
        $this->issue($r);
        return back()->with('status', 'A new code has been sent.');
    }

    private function issue(Request $r): void
    {
        $code = (string) random_int(100000, 999999);
        Cache::put($this->key($r), Hash::make($code), now()->addMinutes(10));
        Cache::forget($this->key($r).':attempts');
        $r->user()->notify(new TwoFactorCode($code));
    }

    private function key(Request $r): string
    {
        return '2fa:'.$r->user()->id;
    }
}
