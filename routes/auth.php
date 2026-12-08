<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;

// Sign In and Sign Out (S1). bootstrap/app.php loads this file inside the web
// middleware group, so every form here is CSRF-protected.

Route::middleware('guest')->group(function (): void {
    Route::get('/sign-in', [SessionController::class, 'create'])->name('login');

    Route::post('/sign-in', [SessionController::class, 'store'])
        ->middleware('throttle:sign-in')
        ->name('login.store');
});

Route::post('/sign-out', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
