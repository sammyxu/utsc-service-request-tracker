<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\HistoryEvent;
use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\NotAssignedAgentException;
use App\Exceptions\NoteRequiredException;
use App\Exceptions\StaleStateException;
use App\Exceptions\TransitionNotPermittedException;
use App\Lifecycle\Lifecycle;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * Moves a request to another state. This is the only code that writes `state`.
 * The checks run in the order of 04 API Design, Precedence (the first failure
 * wins), against the row as it is inside the transaction; any failure writes
 * nothing.
 */
final class TransitionServiceRequest
{
    public function handle(
        ServiceRequest $serviceRequest,
        User $actor,
        ServiceRequestState $to,
        #[SensitiveParameter] ?string $note = null,
        ?ServiceRequestState $expectedState = null,
    ): ServiceRequest {
        // Notes are stored trimmed, and a blank note is no note.
        $note = $note === null || trim($note) === '' ? null : trim($note);

        DB::transaction(function () use ($serviceRequest, $actor, $to, $note, $expectedState): void {
            // Check against the row as it is now. A retry runs every check again.
            $serviceRequest->refresh();
            $from = $serviceRequest->state;

            // One clock for the whole command: the request's dates and every entry's created_at.
            // It is read after the reload, on every attempt, so a command that waited for the
            // row is never stamped before a change that was saved ahead of it.
            $now = now();

            // 1. 409 stale_state: the client last saw a different state.
            if ($expectedState !== null && $expectedState !== $from) {
                throw StaleStateException::for($serviceRequest, $expectedState);
            }

            // 2. 409 invalid_transition: no rule for this pair in any role. This covers
            //    the same state and any change out of Closed.
            if (Lifecycle::rulesBetween($from, $to) === []) {
                throw InvalidTransitionException::for($serviceRequest, $to);
            }

            // 3. 403 forbidden: the pair has rules, but none for the actor's role.
            $rule = Lifecycle::ruleFor($from, $to, $actor->role);

            if ($rule === null) {
                throw TransitionNotPermittedException::for($serviceRequest, $to);
            }

            // 4. 403 not_assignee: an agent rule, and the request is another agent's (D-07).
            //    A requester rule on someone else's request is 403 forbidden.
            if (! $rule->permits($actor, $serviceRequest)) {
                throw $actor->role === Role::Agent
                    ? NotAssignedAgentException::for($serviceRequest)
                    : TransitionNotPermittedException::for($serviceRequest, $to);
            }

            // 5. 422 on note: this rule needs a note.
            if ($rule->noteRequired && $note === null) {
                throw new NoteRequiredException((string) $rule->noteRequiredMessage);
            }

            // 6. Compare-and-swap. The UPDATE changes the row only if its state and assigned
            //    agent are still the ones checked above.
            $changes = ['state' => $to, 'updated_at' => $now];

            // resolved_at is set only in Resolved and Closed: entering Resolved sets it (rule 4),
            // and any other state that is not final clears it (rule 7, Reopen Request).
            if ($to->setsResolvedAt()) {
                $changes['resolved_at'] = $now;
            } elseif (! $to->isFinal()) {
                $changes['resolved_at'] = null;
            }

            // Entering Closed, the final state, sets closed_at (rules 5 and 6).
            if ($to->isFinal()) {
                $changes['closed_at'] = $now;
            }

            $query = ServiceRequest::query()
                ->whereKey($serviceRequest->id)
                ->where('state', $from);

            // Rule 1 on an unassigned request also makes the actor its assigned agent, in the
            // same UPDATE, so two agents can never both take it.
            $assignsActor = $rule->assignsActor($serviceRequest);

            if ($assignsActor) {
                $query->whereNull('assigned_agent_id');
                $changes['assigned_agent_id'] = $actor->id;
                $changes['assigned_at'] = $now;
            } else {
                $query->whereNullSafeEquals('assigned_agent_id', $serviceRequest->assigned_agent_id);
            }

            // No row changed: another change reached it first. Nothing is written.
            if ($query->update($changes) === 0) {
                throw StaleStateException::for($serviceRequest->refresh(), $from);
            }

            // 7. History: the assignment first when rule 1 assigns, then the state change.
            //    Columns not named stay null.
            if ($assignsActor) {
                $serviceRequest->history()->create([
                    'event' => HistoryEvent::AssigneeChanged,
                    'actor_id' => $actor->id,
                    'actor_role' => $actor->role,
                    'from_agent_id' => null,
                    'to_agent_id' => $actor->id,
                    'created_at' => $now,
                ]);
            }

            $serviceRequest->history()->create([
                'event' => HistoryEvent::StateChanged,
                'actor_id' => $actor->id,
                'actor_role' => $actor->role,
                'from_state' => $from->value,
                'to_state' => $to->value,
                'note' => $note,
                'created_at' => $now,
            ]);

            // Ids and codes only: never the note (SD-21).
            DB::afterCommit(function () use ($serviceRequest, $actor, $from, $to, $assignsActor): void {
                if ($assignsActor) {
                    Log::info('service_request.assigned', [
                        'service_request_id' => $serviceRequest->id,
                        'actor_id' => $actor->id,
                        'from_agent_id' => null,
                        'to_agent_id' => $actor->id,
                    ]);
                }

                Log::info('service_request.transitioned', [
                    'service_request_id' => $serviceRequest->id,
                    'actor_id' => $actor->id,
                    'from_state' => $from->value,
                    'to_state' => $to->value,
                ]);
            });
        }, attempts: 3);

        return $serviceRequest->refresh();
    }
}
