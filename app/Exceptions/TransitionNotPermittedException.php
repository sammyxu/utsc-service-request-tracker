<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;

/**
 * 403 forbidden: the lifecycle allows this change, but not for the actor's role
 * (or, for a requester rule, not on someone else's request). The message says who
 * may make it: "Only :who can move :number to :to."
 */
final class TransitionNotPermittedException extends DomainRuleException
{
    public static function for(ServiceRequest $serviceRequest, ServiceRequestState $to): self
    {
        $who = [];

        foreach (Lifecycle::rulesBetween($serviceRequest->state, $to) as $rule) {
            $who[] = self::who($rule, $serviceRequest);
        }

        return new self(__('errors.transition_forbidden', [
            'who' => implode(' or ', array_unique($who)),
            'number' => $serviceRequest->number,
            'to' => $to->label(),
        ]));
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::Forbidden;
    }

    /**
     * The :who phrase for one rule (04 API Design, Lifecycle Rejections): "an agent"
     * for an any-agent rule or for rule 1 on an unassigned request, otherwise "the
     * assigned agent" for an agent rule and "the requester" for a requester rule.
     */
    private static function who(TransitionRule $rule, ServiceRequest $serviceRequest): string
    {
        if ($rule->role === Role::Requester) {
            return __('errors.who.requester');
        }

        if (! $rule->assignedAgentOnly || $rule->assignsActor($serviceRequest)) {
            return __('errors.who.any_agent');
        }

        return __('errors.who.assigned_agent');
    }
}
