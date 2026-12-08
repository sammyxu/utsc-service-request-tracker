<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\KeepAliveController;
use App\Http\Controllers\Web\AssigneeController;
use App\Http\Controllers\Web\FallbackController;
use App\Http\Controllers\Web\ServiceRequestController;
use App\Http\Controllers\Web\TransitionController;
use App\Models\ServiceRequest;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// The web routes (docs/wireframes/README.md, Web Routes); Sign In and Sign Out
// are in routes/auth.php. {serviceRequest} is digits only and resolves through
// visibleTo (AppServiceProvider), so a missing request and someone else's are
// the same 404. Route binding runs after auth, and the can: middleware after
// binding, so the order of answers is: Sign In, 404, then 403.

// Guests land on Sign In; the guest middleware on /sign-in sends anyone already
// signed in on to /requests. This is what Route::redirect() does, but for GET
// (and HEAD) only: Route::redirect() answers every method, and the route table
// lists GET.
Route::get('/', RedirectController::class)
    ->defaults('destination', '/sign-in')
    ->defaults('status', 302)
    ->name('home');

Route::middleware('auth')->group(function (): void {
    // Stay Signed In on the session time-out warning (S9).
    Route::post('/session/keep-alive', [KeepAliveController::class, 'store'])->name('session.keep-alive');

    Route::get('/requests', [ServiceRequestController::class, 'index'])->name('requests.index');

    Route::get('/requests/new', [ServiceRequestController::class, 'create'])
        ->middleware('can:create,'.ServiceRequest::class)
        ->name('requests.create');

    Route::post('/requests', [ServiceRequestController::class, 'store'])->name('requests.store');

    Route::get('/requests/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('requests.show');

    Route::put('/requests/{serviceRequest}/assignee', [AssigneeController::class, 'update'])->name('requests.assignee.update');

    Route::get('/requests/{serviceRequest}/assignee/take-over', [AssigneeController::class, 'confirm'])
        ->middleware('can:assign,serviceRequest')
        ->name('requests.assignee.confirm');

    Route::post('/requests/{serviceRequest}/transitions', [TransitionController::class, 'store'])->name('requests.transitions.store');

    // {state} is a state code; an unknown one is a 404 (implicit enum binding).
    Route::get('/requests/{serviceRequest}/transitions/{state}', [TransitionController::class, 'confirm'])->name('requests.transitions.confirm');
});

// Any other URL, by any method, once no route above (or in routes/auth.php)
// matches: the 404 page, or the router's own 405, inside the web group, so a
// signed-in viewer keeps their header and link (S8). Not behind auth: a guest
// gets the 404 page, not Sign In. /api URLs are left to the API's JSON answers.
Route::any('{fallbackPlaceholder}', FallbackController::class)
    ->where('fallbackPlaceholder', '(?!api(?:/|$)).*')
    ->fallback()
    ->name('fallback');
