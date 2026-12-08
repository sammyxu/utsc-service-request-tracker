<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\HistoryEntryResource;
use App\Models\ServiceRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /api/v1/requests/{id}/history: the entries alone, oldest first and
 * unpaginated, the same list a single-request response embeds. History has no
 * write routes: PUT, PATCH and DELETE are 405.
 */
final class HistoryController extends Controller
{
    public function index(ServiceRequest $serviceRequest): AnonymousResourceCollection
    {
        return HistoryEntryResource::forRequest($serviceRequest);
    }
}
