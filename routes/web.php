<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Public resource request page
Route::get('/request-resource', function () {
    return view('public.resource-request');
})->name('public.resource-request');

Route::post('/request-resource', function (Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'phone' => 'required|string|max:20',
        'resource_types' => 'required|array|min:1',
        'resource_types.*' => 'in:fuel,stationery,vehicle,assets,provisions_monthly,provisions_meetings',
        'description' => 'required|string|max:1000',
    ], [
        'resource_types.required' => 'Please select at least one resource type.',
        'resource_types.min' => 'Please select at least one resource type.',
    ]);

    // Store the request in the database or send an email
    // For now, we'll just flash a success message
    // You can customize this to save to a database table or send notifications
    
    return back()->with('status', 'Your resource request has been submitted successfully! We will contact you soon.');
})->name('public.resource-request.submit');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/hsc.php';
