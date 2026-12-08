<?php

declare(strict_types=1);

namespace App\Lifecycle;

use App\Enums\Role;
use App\Enums\ServiceRequestState as S;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * The lifecycle: which state changes are allowed, and who may make each one.
 *
 * Transcribed from the brief's table "Lifecycle: allowed state transitions",
 * supplied on 2026-12-07, read with Sam's decisions of that day: "Agent" is the
 * request's assigned agent (D-07), and Start Work on an unassigned request
 * assigns it to the agent who starts it (row 1). To change it, see
 * README > Lifecycle > Changing the Lifecycle.
 *
 * Everything here is plain PHP: no database, no HTTP.
 */
final class Lifecycle
{
    public static function initialState(): S
    {
        return S::New;
    }

    /**
     * The seven rules, in the order of 03 Domain and Data Design, Transition Rules.
     *
     * @return list<TransitionRule>
     */
    public static function rules(): array
    {
        return [
            // 1. Brief row 1: "Request becomes assigned to that agent if unassigned."
            new TransitionRule(S::New, S::InProgress, Role::Agent, 'start', 'Start Work',
                assignsIfUnassigned: true),

            // 2. Brief row 2: "A hold reason is required."
            new TransitionRule(S::InProgress, S::OnHold, Role::Agent, 'hold', 'Put on Hold',
                noteRequired: true, noteRequiredMessage: 'Enter a note explaining why the request is on hold.'),

            // 3. Brief row 3 (no rule text).
            new TransitionRule(S::OnHold, S::InProgress, Role::Agent, 'resume', 'Resume Work'),

            // 4. Brief row 4: "Resolution notes are required."
            new TransitionRule(S::InProgress, S::Resolved, Role::Agent, 'resolve', 'Resolve Request',
                noteRequired: true, noteRequiredMessage: 'Enter a note explaining what was done to resolve the request.'),

            // 5 and 6. Brief row 5, "Requester (own request) or Agent": "Requester confirms the issue is fixed."
            new TransitionRule(S::Resolved, S::Closed, Role::Agent, 'close', 'Close Request'),
            new TransitionRule(S::Resolved, S::Closed, Role::Requester, 'close', 'Confirm Resolution'),

            // 7. Brief row 6, "Requester (own request)": "Reopen; a reason is required."
            new TransitionRule(S::Resolved, S::InProgress, Role::Requester, 'reopen', 'Reopen Request',
                noteRequired: true, noteRequiredMessage: 'Enter a note explaining what is still not working.'),

            // Brief row 7, "Closed is final. No further changes are allowed.", is the absence of any rule leaving Closed.
        ];
    }

    /**
     * The states any role may move a request to from this state, in enum order
     * (for the "Allowed next states" in messages).
     *
     * @return list<S>
     */
    public static function targetsFrom(S $from): array
    {
        $targets = [];

        foreach (S::cases() as $to) {
            if (self::rulesBetween($from, $to) !== []) {
                $targets[] = $to;
            }
        }

        return $targets;
    }

    /**
     * A state is final when no rule leaves it.
     */
    public static function isFinal(S $state): bool
    {
        foreach (self::rules() as $rule) {
            if ($rule->from === $state) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<TransitionRule> the rules for this pair, for any role
     */
    public static function rulesBetween(S $from, S $to): array
    {
        $rules = [];

        foreach (self::rules() as $rule) {
            if ($rule->from === $from && $rule->to === $to) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    public static function ruleFor(S $from, S $to, Role $role): ?TransitionRule
    {
        foreach (self::rulesBetween($from, $to) as $rule) {
            if ($rule->role === $role) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * The rules this actor may use on this request now.
     *
     * @return list<TransitionRule>
     */
    public static function availableTo(User $actor, ServiceRequest $serviceRequest): array
    {
        $rules = [];

        foreach (self::rules() as $rule) {
            if ($rule->from === $serviceRequest->state && $rule->permits($actor, $serviceRequest)) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }
}
