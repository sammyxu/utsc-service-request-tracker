<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Transitions\Support;

use App\Models\ServiceRequest;
use App\Models\User;
use InvalidArgumentException;
use Tests\Support\LifecycleFixture;

/**
 * The error bodies the transition and assignment endpoints must return, without
 * correlation_id (the tests compare it with the header separately). The copy is
 * 04 API Design's, typed here as literals; which states, rules and actors it
 * names comes from the test oracle, never from application code.
 */
final class Expected
{
    /** The Title Case state labels (03 Domain and Data Design, States). */
    private const LABELS = [
        'new' => 'New',
        'in_progress' => 'In Progress',
        'on_hold' => 'On Hold',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ];

    public static function label(string $state): string
    {
        return self::LABELS[$state] ?? throw new InvalidArgumentException("No label for the state {$state}.");
    }

    /**
     * The states any role may move a request to from $from, in the fixture's state order.
     *
     * @return list<string>
     */
    public static function allowedNextStates(string $from): array
    {
        $targets = [];

        foreach (LifecycleFixture::allowed() as [$rowFrom, $rowTo]) {
            if ($rowFrom === $from) {
                $targets[] = $rowTo;
            }
        }

        return array_values(array_filter(LifecycleFixture::states(), fn (string $state): bool => in_array($state, $targets, true)));
    }

    /**
     * Whether the fixture has a row for this pair whose actor has this role
     * ('requester' or 'agent').
     */
    public static function hasRuleFor(string $from, string $to, string $role): bool
    {
        foreach (LifecycleFixture::rowsBetween($from, $to) as [, , $actor]) {
            if (LifecycleFixture::actor($actor)['role'] === $role) {
                return true;
            }
        }

        return false;
    }

    /**
     * The :who phrase of the forbidden message, read from the fixture's actor
     * column (06 Test Strategy, Test Oracle): two different phrases are joined
     * with " or ".
     */
    public static function who(string $from, string $to, bool $unassigned): string
    {
        $phrases = [];

        foreach (LifecycleFixture::rowsBetween($from, $to) as [, , $actor]) {
            $phrases[] = match ($actor) {
                'requester' => 'the requester',
                'assigned_agent' => 'the assigned agent',
                'assigned_agent_or_any_if_unassigned' => $unassigned ? 'an agent' : 'the assigned agent',
                'any_agent' => 'an agent',
                default => throw new InvalidArgumentException("Unknown actor in the lifecycle fixture: {$actor}."),
            };
        }

        if ($phrases === []) {
            throw new InvalidArgumentException("The lifecycle fixture has no rule from {$from} to {$to}.");
        }

        return implode(' or ', array_values(array_unique($phrases)));
    }

    /**
     * 409 invalid_transition: the same-state, final-state or allowed-next-states copy.
     *
     * @return array<string, mixed>
     */
    public static function invalidTransition(ServiceRequest $serviceRequest, string $from, string $to): array
    {
        $number = $serviceRequest->number;
        $allowed = self::allowedNextStates($from);

        $message = match (true) {
            $from === $to => "{$number} is already ".self::label($from).'.',
            in_array($from, LifecycleFixture::final(), true) => "{$number} is ".self::label($from).', a final state, so its state cannot change.',
            default => "{$number} cannot move from ".self::label($from).' to '.self::label($to).'. Allowed next states: '
                .implode(' | ', array_map(self::label(...), $allowed)).'.',
        };

        return [
            'message' => $message,
            'code' => 'invalid_transition',
            'current_state' => $from,
            'requested_state' => $to,
            'allowed_next_states' => $allowed,
        ];
    }

    /**
     * 403 forbidden: the pair has rules, but none for the caller's role.
     *
     * @return array<string, mixed>
     */
    public static function forbidden(ServiceRequest $serviceRequest, string $from, string $to, bool $unassigned = false): array
    {
        return [
            'message' => 'Only '.self::who($from, $to, $unassigned)." can move {$serviceRequest->number} to ".self::label($to).'.',
            'code' => 'forbidden',
        ];
    }

    /**
     * 403 not_assignee: an agent rule, and another agent holds the request.
     *
     * @return array<string, mixed>
     */
    public static function notAssignee(ServiceRequest $serviceRequest, User $holder): array
    {
        return [
            'message' => "Only the assigned agent can change the state of {$serviceRequest->number}. It is assigned to {$holder->name}. Take it over if you need to work on it.",
            'code' => 'not_assignee',
            'assigned_agent' => self::agent($holder),
        ];
    }

    /**
     * 409 stale_state: the request is no longer in the state the client saw.
     *
     * @return array<string, mixed>
     */
    public static function staleState(ServiceRequest $serviceRequest, string $expected, string $current): array
    {
        return [
            'message' => "{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now ".self::label($current).'. Check the latest details, then try again.',
            'code' => 'stale_state',
            'expected_state' => $expected,
            'current_state' => $current,
        ];
    }

    /**
     * 422 validation_failed on one field, with that field's one message.
     *
     * @return array<string, mixed>
     */
    public static function invalidField(string $field, string $message): array
    {
        return [
            'message' => "1 field is invalid: {$field}.",
            'code' => 'validation_failed',
            'errors' => [$field => [$message]],
        ];
    }

    /**
     * 404 request_not_found: identical for a missing id and someone else's request.
     *
     * @return array<string, mixed>
     */
    public static function requestNotFound(): array
    {
        return ['message' => 'Request not found.', 'code' => 'request_not_found'];
    }

    /**
     * 403 forbidden from the policy: a requester asking to assign.
     *
     * @return array<string, mixed>
     */
    public static function onlyAgentsAssign(): array
    {
        return ['message' => 'Only agents can assign requests.', 'code' => 'forbidden'];
    }

    /**
     * 409 request_in_final_state: Closed requests keep their assignment.
     *
     * @return array<string, mixed>
     */
    public static function requestInFinalState(ServiceRequest $serviceRequest, string $state): array
    {
        return [
            'message' => "{$serviceRequest->number} is ".self::label($state).', a final state, so its assignment cannot change.',
            'code' => 'request_in_final_state',
            'current_state' => $state,
        ];
    }

    /**
     * 409 already_assigned: another agent holds the request.
     *
     * @return array<string, mixed>
     */
    public static function alreadyAssigned(ServiceRequest $serviceRequest, User $holder): array
    {
        return [
            'message' => "{$serviceRequest->number} is already assigned to {$holder->name}. Take it over if you need to work on it.",
            'code' => 'already_assigned',
            'assigned_agent' => self::agent($holder),
        ];
    }

    /**
     * 409 already_assigned: the take-over named an agent who no longer holds the request.
     *
     * @return array<string, mixed>
     */
    public static function staleTakeOver(ServiceRequest $serviceRequest, User $holder): array
    {
        return [
            'message' => "{$serviceRequest->number} is now assigned to {$holder->name}, so it was not taken over. Check the latest details, then try again.",
            'code' => 'already_assigned',
            'assigned_agent' => self::agent($holder),
        ];
    }

    /**
     * 401 unauthenticated.
     *
     * @return array<string, mixed>
     */
    public static function unauthenticated(): array
    {
        return [
            'message' => 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.',
            'code' => 'unauthenticated',
        ];
    }

    /**
     * An agent as error bodies and history entries show one: no email.
     *
     * @return array{id: int, name: string, role: string}
     */
    public static function agent(User $agent): array
    {
        return ['id' => $agent->id, 'name' => $agent->name, 'role' => 'agent'];
    }
}
