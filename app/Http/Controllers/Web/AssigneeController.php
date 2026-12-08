<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\AssignServiceRequest;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesSignedInUser;
use App\Http\Requests\Web\UpdateAssigneeRequest;
use App\Models\ServiceRequest;
use App\Support\AvailableActions;
use App\Support\ConfirmStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Assign to Me (S6) and Take Over (its S7 confirm step). AssignServiceRequest
 * decides every outcome; a rejection returns to the detail page with its
 * message (bootstrap/app.php, DomainRejectionRedirect).
 */
final class AssigneeController extends Controller
{
    use ResolvesSignedInUser;

    /**
     * PUT /requests/{serviceRequest}/assignee: Assign to Me posts only form_id
     * assign-to-me (DP-08); Take Over posts take_over_from and an optional note.
     */
    public function update(UpdateAssigneeRequest $request, ServiceRequest $serviceRequest, AssignServiceRequest $assign): RedirectResponse
    {
        $user = $this->signedInUser($request);
        $previousAgent = $serviceRequest->assignedAgent;

        $serviceRequest = $assign->handle($serviceRequest, $user, $request->takeOverFrom(), $request->note());

        $message = $previousAgent !== null && $previousAgent->id !== $user->id
            ? __('actions.taken_over', ['number' => $serviceRequest->number, 'agent' => $previousAgent->name])
            : __('actions.assigned', ['number' => $serviceRequest->number]);

        return redirect()->route('requests.show', $serviceRequest)->with('success', $message);
    }

    /**
     * GET /requests/{serviceRequest}/assignee/take-over, behind can:assign (requesters
     * get the 403 page). It renders only while another agent holds the request and
     * it is not final; otherwise the detail page says why there is nothing to confirm.
     */
    public function confirm(Request $request, ServiceRequest $serviceRequest): View|RedirectResponse
    {
        $user = $this->signedInUser($request);
        $step = ConfirmStep::takeOverFor($serviceRequest, AvailableActions::for($user, $serviceRequest));

        if ($step === null) {
            $message = $serviceRequest->state->isFinal()
                ? __('transitions.unavailable', ['number' => $serviceRequest->number, 'state' => $serviceRequest->state->label()])
                : __('actions.nothing_to_take_over', ['number' => $serviceRequest->number]);

            return redirect()->route('requests.show', $serviceRequest)->with('information', $message);
        }

        return view('service-requests.confirm', [
            'serviceRequest' => $serviceRequest,
            'step' => $step,
        ]);
    }
}
