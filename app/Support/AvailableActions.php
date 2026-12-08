<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * What a viewer may do to a request now: the buttons on the detail pages and
 * the confirm steps that may open. It asks the lifecycle for the state changes
 * (Lifecycle::availableTo()) and the policy for assignment, and reads the
 * assignment outcomes of 03 Domain and Data Design, Assignment Rules: an agent
 * may Assign to Me while the request is unassigned and Take Over while another
 * agent holds it, never once it is in a final state. It is a hint computed in
 * memory; the actions re-check every submission.
 *
 * The one source of these answers: the web's detail pages and confirm steps
 * read it directly, and the API's ServiceRequestResource turns it into the
 * actions member.
 */
final readonly class AvailableActions
{
    /**
     * @param  list<TransitionRule>  $transitions
     */
    private function __construct(
        public bool $assignToMe,
        public bool $takeOver,
        public array $transitions,
    ) {}

    public static function for(User $viewer, ServiceRequest $serviceRequest): self
    {
        $mayAssign = Gate::forUser($viewer)->inspect('assign', $serviceRequest)->allowed()
            && ! $serviceRequest->state->isFinal();
        $holder = $serviceRequest->assigned_agent_id;

        return new self(
            assignToMe: $mayAssign && $holder === null,
            takeOver: $mayAssign && $holder !== null && $holder !== $viewer->id,
            transitions: Lifecycle::availableTo($viewer, $serviceRequest),
        );
    }

    /**
     * The rule this viewer would use to move the request to that state now, if any.
     */
    public function transitionTo(ServiceRequestState $to): ?TransitionRule
    {
        foreach ($this->transitions as $rule) {
            if ($rule->to === $to) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * Whether the viewer has any action at all on this request.
     */
    public function any(): bool
    {
        return $this->assignToMe || $this->takeOver || $this->transitions !== [];
    }
}
