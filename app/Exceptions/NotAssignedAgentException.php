<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * 403 not_assignee: an agent rule, and the actor is not the request's assigned
 * agent. Only the assigned agent makes agent changes (D-07); another agent takes
 * the request over first.
 */
final class NotAssignedAgentException extends DomainRuleException
{
    private function __construct(string $message, private readonly ?User $assignedAgent)
    {
        parent::__construct($message);
    }

    public static function for(ServiceRequest $serviceRequest): self
    {
        $agent = $serviceRequest->assignedAgent;

        // An unassigned request can only reach here under a later lifecycle: with the
        // official one, Start Work, the only rule leaving New, assigns the actor instead.
        $message = $agent === null
            ? __('errors.not_assignee_unassigned', ['number' => $serviceRequest->number])
            : __('errors.not_assignee', ['number' => $serviceRequest->number, 'agent' => $agent->name]);

        return new self($message, $agent);
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::NotAssignee;
    }

    public function extensions(): array
    {
        return ['assigned_agent' => self::agentSummary($this->assignedAgent)];
    }
}
