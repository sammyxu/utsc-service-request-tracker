<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * 409 already_assigned: another agent holds the request, so Assign to Me cannot
 * take it, and a Take Over must name that agent.
 */
final class AlreadyAssignedException extends DomainRuleException
{
    private function __construct(string $message, private readonly ?User $assignedAgent)
    {
        parent::__construct($message);
    }

    /**
     * Another agent holds the request, and the caller did not ask to take it over,
     * or another change reached the row first.
     */
    public static function heldByAnother(ServiceRequest $serviceRequest): self
    {
        $agent = $serviceRequest->assignedAgent;

        return new self(__('errors.already_assigned', ['number' => $serviceRequest->number, 'agent' => $agent?->name]), $agent);
    }

    /**
     * The take-over named an agent who no longer holds the request.
     */
    public static function staleTakeOver(ServiceRequest $serviceRequest): self
    {
        $agent = $serviceRequest->assignedAgent;

        return new self(__('errors.stale_take_over', ['number' => $serviceRequest->number, 'agent' => $agent?->name]), $agent);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::AlreadyAssigned;
    }

    public function extensions(): array
    {
        return ['assigned_agent' => self::agentSummary($this->assignedAgent)];
    }
}
