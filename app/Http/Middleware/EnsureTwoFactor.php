<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** When two-factor sign-in is required, every signed-in session must enter an emailed / SMS one-time code first. */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Settings::get('require_2fa', false) && ! $request->session()->get('2fa_ok') && ! $request->routeIs('two-factor.*', 'logout')) {
            return redirect()->route('two-factor.show');
        }
        return $next($request);
    }
}
