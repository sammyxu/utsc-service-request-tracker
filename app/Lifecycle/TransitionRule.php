<?php

declare(strict_types=1);

namespace App\Lifecycle;

use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * One allowed state change: from one state to another, by one role.
 */
final readonly class TransitionRule
{
    public function __construct(
        public ServiceRequestState $from,
        public ServiceRequestState $to,
        public Role $role,
        public string $action,                      // start | hold | resume | resolve | close | reopen
        public string $label,                       // Title Case button label
        public bool $noteRequired = false,
        public ?string $noteRequiredMessage = null, // sentence case; set when $noteRequired
        public bool $assignedAgentOnly = true,      // agent rules; requester rules are always owner-only
        public bool $assignsIfUnassigned = false,   // rule 1: any agent may act while unassigned, and becomes the assigned agent
    ) {}

    /**
     * Whether this actor may use this rule on this request now.
     */
    public function permits(User $actor, ServiceRequest $serviceRequest): bool
    {
        if ($actor->role !== $this->role) {
            return false;
        }

        return match ($this->role) {
            Role::Requester => $serviceRequest->requester_id === $actor->id,
            Role::Agent => ! $this->assignedAgentOnly
                || $serviceRequest->assigned_agent_id === $actor->id
                || ($this->assignsIfUnassigned && $serviceRequest->assigned_agent_id === null),
        };
    }

    /**
     * Whether using this rule also makes the actor the request's assigned agent.
     */
    public function assignsActor(ServiceRequest $serviceRequest): bool
    {
        return $this->assignsIfUnassigned && $serviceRequest->assigned_agent_id === null;
    }
}
