<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'employee_id' => [
                'required', 
                'string', 
                'regex:/^\d{7}[A-Z]$/',
                'unique:users,employee_id'
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 
                'string', 
                'lowercase', 
                'email', 
                'max:255', 
                'unique:'.User::class,
                'ends_with:@hsc.org.zw'
            ],
            'phone' => ['required', 'string', 'max:50'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation' => ['required', 'string', 'max:255'],
            'location_id' => ['required', 'exists:locations,id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'acceptable_use_policy' => ['required', 'accepted'],
        ], [
            'employee_id.regex' => 'Employment Number must be 7 digits followed by a capital letter (e.g., 1234567A)',
            'email.ends_with' => 'Email must be an official HSC work email ending with @hsc.org.zw',
            'acceptable_use_policy.accepted' => 'You must accept the Acceptable Use Policy to register',
        ]);

        $user = User::create([
            'employee_id' => $request->employee_id,
            'name' => $request->first_name . ' ' . $request->last_name,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'department_id' => $request->department_id,
            'designation' => $request->designation,
            'location_id' => $request->location_id,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(RouteServiceProvider::HOME);
    }
}
