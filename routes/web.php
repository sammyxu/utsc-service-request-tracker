<?php

declare(strict_types=1);

use App\Http\Controllers\Web\ServiceRequestController;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// Guests land on Sign In; the guest middleware on /sign-in sends anyone already
// signed in on to /requests. This is what Route::redirect() does, but for GET
// (and HEAD) only: Route::redirect() answers every method, and the route table
// lists GET.
Route::get('/', RedirectController::class)
    ->defaults('destination', '/sign-in')
    ->defaults('status', 302)
    ->name('home');

Route::middleware('auth')->group(function (): void {
    Route::get('/requests', [ServiceRequestController::class, 'index'])->name('requests.index');
});
