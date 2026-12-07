<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\AssignServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAssigneeRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * PUT /api/v1/requests/{id}/assignee: Assign to Me, or Take Over with
 * take_over_from. The assigned agent is always the caller. It is a PUT because
 * doing it twice has the same effect as doing it once: the second call is a 200
 * with no change.
 */
final class AssigneeController extends Controller
{
    public function update(UpdateAssigneeRequest $request, ServiceRequest $serviceRequest, #[CurrentUser] User $user, AssignServiceRequest $assign): ServiceRequestResource
    {
        $serviceRequest = $assign->handle($serviceRequest, $user, $request->takeOverFrom(), $request->note());

        return ServiceRequestResource::detail($serviceRequest);
    }
}
