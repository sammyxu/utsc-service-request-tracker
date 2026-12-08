<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\TransitionServiceRequest;
use App\Enums\ServiceRequestState;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesSignedInUser;
use App\Http\Requests\Web\StoreTransitionRequest;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Support\AvailableActions;
use App\Support\ConfirmStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

/**
 * State changes from the detail pages (S4, S6) and the confirm steps for
 * changes into a final state (S7). TransitionServiceRequest decides whether a
 * change is allowed; a rejection returns to the detail page with its message
 * (bootstrap/app.php, DomainRejectionRedirect).
 */
final class TransitionController extends Controller
{
    use ResolvesSignedInUser;

    /**
     * POST /requests/{serviceRequest}/transitions: to_state, note, expected_state and form_id.
     */
    public function store(StoreTransitionRequest $request, ServiceRequest $serviceRequest, TransitionServiceRequest $transition): RedirectResponse
    {
        $user = $this->signedInUser($request);
        $to = $request->toState();
        $from = $request->expectedState() ?? $serviceRequest->state;
        $wasUnassigned = $serviceRequest->assigned_agent_id === null;

        $serviceRequest = $transition->handle($serviceRequest, $user, $to, $request->note(), $request->expectedState());

        $rule = Lifecycle::ruleFor($from, $to, $user->role);
        $assigned = $wasUnassigned && $serviceRequest->assigned_agent_id === $user->id;

        return redirect()->route('requests.show', $serviceRequest)
            ->with('success', self::successMessage($rule, $assigned, $serviceRequest, $from, $to));
    }

    /**
     * GET /requests/{serviceRequest}/transitions/{state}: the confirm step for a change
     * into a final state. An unknown or non-final state is a 404; a change this viewer
     * cannot make now (after Back or a reload) returns to the detail page with an
     * information message.
     */
    public function confirm(Request $request, ServiceRequest $serviceRequest, ServiceRequestState $state): View|RedirectResponse
    {
        $user = $this->signedInUser($request);

        if (! $state->isFinal()) {
            abort(404);
        }

        Gate::forUser($user)->authorize('transition', $serviceRequest);

        $rule = AvailableActions::for($user, $serviceRequest)->transitionTo($state);

        if ($rule === null) {
            return redirect()->route('requests.show', $serviceRequest)->with('information', __('transitions.unavailable', [
                'number' => $serviceRequest->number,
                'state' => $serviceRequest->state->label(),
            ]));
        }

        return view('service-requests.confirm', [
            'serviceRequest' => $serviceRequest,
            'step' => ConfirmStep::transition($serviceRequest, $rule),
        ]);
    }

    /**
     * The success message (S9), keyed in lang/en/transitions.php by the rule's role
     * and action key; "{action}_and_assign" when the change also assigned the
     * request to the agent (rule 1), and the generic fallback for any other key.
     */
    private static function successMessage(?TransitionRule $rule, bool $assigned, ServiceRequest $serviceRequest, ServiceRequestState $from, ServiceRequestState $to): string
    {
        $keys = [];

        if ($rule !== null) {
            $base = 'transitions.success.'.$rule->role->value.'.'.$rule->action;

            if ($assigned) {
                $keys[] = $base.'_and_assign';
            }

            $keys[] = $base;
        }

        $keys[] = 'transitions.success.fallback';
        $replace = ['number' => $serviceRequest->number, 'from' => $from->label(), 'to' => $to->label()];

        foreach ($keys as $key) {
            $message = Lang::has($key) ? __($key, $replace) : null;

            if (is_string($message)) {
                return $message;
            }
        }

        return $serviceRequest->number;
    }
}
