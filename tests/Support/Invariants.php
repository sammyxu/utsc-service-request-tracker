<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * The invariants that hold after every command (03 Domain and Data Design,
 * Invariants after Every Command). They read the raw rows, not the models, so a
 * cast cannot hide a bad value. State codes are literals or come from the test
 * oracle, never from application code.
 */
final class Invariants
{
    /** The states that always have an assigned agent. */
    private const STATES_WITH_AN_AGENT = ['in_progress', 'on_hold', 'resolved', 'closed'];

    /** The states in which resolved_at is set. */
    private const STATES_WITH_RESOLVED_AT = ['resolved', 'closed'];

    public static function assertHold(int $serviceRequestId): void
    {
        $request = DB::table('service_requests')->where('id', $serviceRequestId)->first();
        $entries = DB::table('history_entries')->where('service_request_id', $serviceRequestId)->orderBy('created_at')->orderBy('id')->get()->all();
        $roles = DB::table('users')->pluck('role', 'id')->all();

        expect($request)->not->toBeNull()
            ->and($entries)->not->toBe([]);

        $state = $request->state;
        $label = "Request {$serviceRequestId} in {$state}";

        // State is a known code.
        expect(LifecycleFixture::states())->toContain($state);

        // In Progress, On Hold, Resolved and Closed have an assigned agent.
        if (in_array($state, self::STATES_WITH_AN_AGENT, true)) {
            expect($request->assigned_agent_id)->not->toBeNull("{$label} has no assigned agent");
        }

        // assigned_at is null exactly when assigned_agent_id is null.
        expect($request->assigned_at === null)->toBe($request->assigned_agent_id === null, "{$label}: assigned_at and assigned_agent_id disagree");

        // resolved_at is set exactly in Resolved and Closed; closed_at exactly in Closed.
        expect($request->resolved_at !== null)->toBe(in_array($state, self::STATES_WITH_RESOLVED_AT, true), "{$label}: resolved_at")
            ->and($request->closed_at !== null)->toBe($state === 'closed', "{$label}: closed_at");

        // The assigned agent has role agent, the requester role requester.
        expect($roles[$request->requester_id])->toBe('requester');

        if ($request->assigned_agent_id !== null) {
            expect($roles[$request->assigned_agent_id])->toBe('agent');
        }

        // Exactly one created entry, first, to_state = the initial state, actor = the requester.
        $created = array_values(array_filter($entries, fn (object $entry): bool => $entry->event === 'created'));

        expect($created)->toHaveCount(1)
            ->and($entries[0]->event)->toBe('created')
            ->and($entries[0]->to_state)->toBe(LifecycleFixture::initial())
            ->and($entries[0]->actor_id)->toBe($request->requester_id);

        // The latest state-bearing entry's to_state equals state.
        $stateBearing = array_values(array_filter($entries, fn (object $entry): bool => in_array($entry->event, ['created', 'state_changed'], true)));

        expect(end($stateBearing)->to_state)->toBe($state, "{$label}: the history ends in another state");

        // Replaying the assignee_changed entries gives assigned_agent_id.
        $agent = null;

        foreach ($entries as $entry) {
            if ($entry->event === 'assignee_changed') {
                expect($entry->from_agent_id)->toBe($agent, "{$label}: an assignment entry does not start from the previous agent");
                $agent = $entry->to_agent_id;
            }
        }

        expect($agent)->toBe($request->assigned_agent_id, "{$label}: replaying the assignments gives another agent");

        // updated_at equals the latest entry's created_at.
        expect($request->updated_at)->toBe(end($entries)->created_at);

        // No timestamp precedes created_at; resolved_at is not after closed_at.
        foreach ([$request->updated_at, $request->assigned_at, $request->resolved_at, $request->closed_at] as $timestamp) {
            if ($timestamp !== null) {
                expect($timestamp >= $request->created_at)->toBeTrue("{$label}: {$timestamp} is before created_at");
            }
        }

        foreach ($entries as $entry) {
            expect($entry->created_at >= $request->created_at)->toBeTrue("{$label}: an entry is older than the request");
        }

        if ($request->resolved_at !== null && $request->closed_at !== null) {
            expect($request->resolved_at <= $request->closed_at)->toBeTrue("{$label}: resolved after it was closed");
        }

        // No state_changed entry stays in one state; no assignee_changed entry stays with one agent.
        foreach ($entries as $entry) {
            if ($entry->event === 'state_changed') {
                expect($entry->from_state)->not->toBe($entry->to_state);
            }

            if ($entry->event === 'assignee_changed') {
                expect($entry->from_agent_id)->not->toBe($entry->to_agent_id);
            }
        }
    }
}
