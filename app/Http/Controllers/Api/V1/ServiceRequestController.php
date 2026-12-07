<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\SubmitServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Resources\ServiceRequestCollection;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Queries\ListServiceRequests;
use App\Queries\ServiceRequestFilters;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * List, submit and view requests. Visibility is already settled before any of
 * these runs: the list is scoped to the caller, and {serviceRequest} resolves
 * only to a request the caller may see (404 otherwise).
 */
final class ServiceRequestController extends Controller
{
    /**
     * GET /api/v1/requests: the caller's visible requests, filtered and paginated.
     * Invalid filter values are a 400.
     */
    public function index(Request $request, #[CurrentUser] User $user, ListServiceRequests $list): ServiceRequestCollection
    {
        $filters = ServiceRequestFilters::strict($request->query());

        return new ServiceRequestCollection($list->handle($user, $filters), $filters);
    }

    /**
     * POST /api/v1/requests: 201 with the new request and its Location.
     */
    public function store(StoreServiceRequestRequest $request, #[CurrentUser] User $user, SubmitServiceRequest $submit): JsonResponse
    {
        $serviceRequest = $submit->handle($user, $request->title(), $request->description(), $request->category(), $request->priority());

        return ServiceRequestResource::detail($serviceRequest)
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.requests.show', $serviceRequest));
    }

    /**
     * GET /api/v1/requests/{id}: one request with its actions and history.
     */
    public function show(ServiceRequest $serviceRequest): ServiceRequestResource
    {
        return ServiceRequestResource::detail($serviceRequest);
    }
}
