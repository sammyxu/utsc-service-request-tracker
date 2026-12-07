<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Category;
use App\Enums\HistoryEvent;
use App\Enums\Priority;
use App\Enums\Role;
use App\Lifecycle\Lifecycle;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * A requester submits a request. It starts in the lifecycle's initial state,
 * unassigned, with one `created` history entry, all in one transaction.
 *
 * The values arrive validated (StoreServiceRequestRequest); this action decides
 * only what the server owns: the requester, the state and the dates.
 */
final class SubmitServiceRequest
{
    public function handle(
        User $requester,
        #[SensitiveParameter] string $title,
        #[SensitiveParameter] string $description,
        Category $category,
        Priority $priority,
    ): ServiceRequest {
        // Only requesters submit (A-04). The policy refuses agents first on the web and the API.
        if ($requester->role !== Role::Requester) {
            throw new AuthorizationException(__('errors.only_requesters_submit'));
        }

        return DB::transaction(function () use ($requester, $title, $description, $category, $priority): ServiceRequest {
            // One clock for the whole command: the request's dates and the entry's created_at,
            // read on every attempt.
            $now = now();

            $serviceRequest = new ServiceRequest([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'priority' => $priority,
            ]);
            $serviceRequest->requester_id = $requester->id;
            $serviceRequest->state = Lifecycle::initialState();
            $serviceRequest->created_at = $now;
            $serviceRequest->updated_at = $now;
            $serviceRequest->save();

            // Columns not named stay null: no previous state, no agents, no note.
            $serviceRequest->history()->create([
                'event' => HistoryEvent::Created,
                'actor_id' => $requester->id,
                'actor_role' => $requester->role,
                'to_state' => $serviceRequest->state->value,
                'created_at' => $now,
            ]);

            // Ids and codes only: never the title or description (SD-21).
            DB::afterCommit(fn () => Log::info('service_request.submitted', [
                'service_request_id' => $serviceRequest->id,
                'actor_id' => $requester->id,
            ]));

            return $serviceRequest;
        }, attempts: 3);
    }
}
