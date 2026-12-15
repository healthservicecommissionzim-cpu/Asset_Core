<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs people out after N idle minutes (Security settings). 0 = off. */
class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next)
    {
        $minutes = (int) Settings::get('idle_timeout_minutes', 60);

        if (Auth::check() && $minutes > 0) {
            $last = $request->session()->get('last_activity');
            if ($last && now()->timestamp - $last > $minutes * 60) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['email' => "You were signed out after {$minutes} minutes of inactivity."]);
            }
            $request->session()->put('last_activity', now()->timestamp);
        }
        return $next($request);
    }
}
