<?php

declare(strict_types=1);

use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// Guests land on Sign In. Once M2 adds the sign-in routes, the guest middleware
// on /sign-in sends anyone already signed in on to /requests. This is what
// Route::redirect() does, but for GET (and HEAD) only: Route::redirect()
// answers every method, and the route table lists GET.
Route::get('/', RedirectController::class)
    ->defaults('destination', '/sign-in')
    ->defaults('status', 302)
    ->name('home');
