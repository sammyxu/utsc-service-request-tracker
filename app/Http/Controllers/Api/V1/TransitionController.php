<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\TransitionServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransitionRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * POST /api/v1/requests/{id}/transitions: move a request to another state. A
 * state change is a command checked against the lifecycle and recorded in
 * History, not a field edit, so it is a POST; it returns 200 with the updated
 * request. Every rule is TransitionServiceRequest's.
 */
final class TransitionController extends Controller
{
    public function store(StoreTransitionRequest $request, ServiceRequest $serviceRequest, #[CurrentUser] User $user, TransitionServiceRequest $transition): ServiceRequestResource
    {
        $serviceRequest = $transition->handle($serviceRequest, $user, $request->toState(), $request->note(), $request->expectedState());

        return ServiceRequestResource::detail($serviceRequest);
    }
}
