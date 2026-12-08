<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AssigneeController;
use App\Http\Controllers\Api\V1\HistoryController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\TransitionController;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Route;

/*
| The versioned JSON API (04 API Design). bootstrap/app.php loads this file under
| the /api prefix in the api middleware group, which starts with
| ForceJsonResponse and RejectMalformedJson. Every request parameter is
| {serviceRequest}: digits only, and bound through visibleTo, so a request the
| caller cannot see is a 404 on every endpoint (SD-07). Unsupported methods are
| 405; HEAD works on every GET.
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // The one endpoint that works without a token.
    Route::post('tokens', [TokenController::class, 'store'])
        ->middleware('throttle:sign-in')
        ->name('tokens.store');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::delete('tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::get('me', [MeController::class, 'show'])->name('me.show');
        Route::get('meta', [MetaController::class, 'show'])->name('meta.show');

        Route::get('requests', [ServiceRequestController::class, 'index'])
            ->middleware('can:viewAny,'.ServiceRequest::class)
            ->name('requests.index');
        Route::post('requests', [ServiceRequestController::class, 'store'])->name('requests.store');
        Route::get('requests/{serviceRequest}', [ServiceRequestController::class, 'show'])
            ->middleware('can:view,serviceRequest')
            ->name('requests.show');

        Route::get('requests/{serviceRequest}/history', [HistoryController::class, 'index'])
            ->middleware('can:view,serviceRequest')
            ->name('requests.history.index');

        Route::put('requests/{serviceRequest}/assignee', [AssigneeController::class, 'update'])->name('requests.assignee.update');

        Route::post('requests/{serviceRequest}/transitions', [TransitionController::class, 'store'])->name('requests.transitions.store');
    });
});
