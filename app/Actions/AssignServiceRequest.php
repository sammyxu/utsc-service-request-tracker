<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\HistoryEvent;
use App\Enums\Role;
use App\Exceptions\AlreadyAssignedException;
use App\Exceptions\RequestInFinalStateException;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * Assign to Me, or Take Over when $takeOverFrom names the agent who holds the
 * request. The assigned agent is always the caller, and the state never changes.
 * The outcomes run in the order of 03 Domain and Data Design, Assignment Rules;
 * the row numbers below are that table's.
 */
final class AssignServiceRequest
{
    public function handle(
        ServiceRequest $serviceRequest,
        User $agent,
        ?int $takeOverFrom = null,
        #[SensitiveParameter] ?string $note = null,
    ): ServiceRequest {
        // Row 1: only agents assign, and only to themselves. The policy refuses requesters
        // first on the web and the API.
        if ($agent->role !== Role::Agent) {
            throw new AuthorizationException(__('errors.only_agents_assign'));
        }

        // Notes are stored trimmed, and a blank note is no note.
        $note = $note === null || trim($note) === '' ? null : trim($note);

        DB::transaction(function () use ($serviceRequest, $agent, $takeOverFrom, $note): void {
            // Check against the row as it is now. A retry runs every check again.
            $serviceRequest->refresh();
            $previousAgentId = $serviceRequest->assigned_agent_id;

            // One clock for the whole command: the request's dates and the entry's created_at.
            // It is read after the reload, on every attempt, so a command that waited for the
            // row is never stamped before a change that was saved ahead of it.
            $now = now();

            // Row 2: Closed is final, so its assignment cannot change.
            if ($serviceRequest->state->isFinal()) {
                throw RequestInFinalStateException::for($serviceRequest);
            }

            // Row 3: already the caller's. Nothing changes and nothing is written.
            if ($previousAgentId === $agent->id) {
                return;
            }

            // Row 5: another agent holds it, and this is not a take-over.
            if ($previousAgentId !== null && $takeOverFrom === null) {
                throw AlreadyAssignedException::heldByAnother($serviceRequest);
            }

            // Row 7: a take-over from an agent who no longer holds it.
            if ($previousAgentId !== null && $takeOverFrom !== $previousAgentId) {
                throw AlreadyAssignedException::staleTakeOver($serviceRequest);
            }

            // Rows 4 and 6: compare-and-swap. The UPDATE changes the row only if its state and
            // assigned agent are still the ones checked above (an unassigned row matches null).
            $changed = ServiceRequest::query()
                ->whereKey($serviceRequest->id)
                ->where('state', $serviceRequest->state)
                ->whereNullSafeEquals('assigned_agent_id', $previousAgentId)
                ->update(['assigned_agent_id' => $agent->id, 'assigned_at' => $now, 'updated_at' => $now]);

            // Row 8: another change reached the row first. Nothing is written.
            if ($changed === 0) {
                $serviceRequest->refresh();

                throw $serviceRequest->state->isFinal()
                    ? RequestInFinalStateException::for($serviceRequest)
                    : AlreadyAssignedException::heldByAnother($serviceRequest);
            }

            $serviceRequest->history()->create([
                'event' => HistoryEvent::AssigneeChanged,
                'actor_id' => $agent->id,
                'actor_role' => $agent->role,
                'from_agent_id' => $previousAgentId,
                'to_agent_id' => $agent->id,
                'note' => $note,
                'created_at' => $now,
            ]);

            // Ids only: never the note (SD-21).
            DB::afterCommit(fn () => Log::info('service_request.assigned', [
                'service_request_id' => $serviceRequest->id,
                'actor_id' => $agent->id,
                'from_agent_id' => $previousAgentId,
                'to_agent_id' => $agent->id,
            ]));
        }, attempts: 3);

        return $serviceRequest->refresh();
    }
}
