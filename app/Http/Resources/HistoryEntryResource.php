<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ServiceRequestState;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One history entry (03 Domain and Data Design, History, API Shape). event and
 * actor_role are codes only; state labels come from the enum, falling back to
 * the code for a state the lifecycle no longer has. People here never carry
 * email. Every key is always present.
 *
 * @property HistoryEntry $resource
 */
final class HistoryEntryResource extends JsonResource
{
    /**
     * What an entry shows besides its own columns.
     */
    public const RELATIONS = ['actor', 'fromAgent', 'toAgent'];

    /**
     * A request's whole history, oldest first, unpaginated.
     */
    public static function forRequest(ServiceRequest $serviceRequest): AnonymousResourceCollection
    {
        $serviceRequest->loadMissing(array_map(fn (string $relation): string => "history.{$relation}", self::RELATIONS));

        return self::collection($serviceRequest->history);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $entry = $this->resource;

        return [
            'id' => $entry->id,
            'event' => $entry->event->value,
            'actor' => (new UserSummaryResource($entry->actor))->withoutEmail(),
            'actor_role' => $entry->actor_role->value,
            'from_state' => $entry->from_state,
            'from_state_label' => self::stateLabel($entry->from_state),
            'to_state' => $entry->to_state,
            'to_state_label' => self::stateLabel($entry->to_state),
            'from_agent' => $entry->fromAgent === null ? null : (new UserSummaryResource($entry->fromAgent))->withoutEmail(),
            'to_agent' => $entry->toAgent === null ? null : (new UserSummaryResource($entry->toAgent))->withoutEmail(),
            'note' => $entry->note,
            'created_at' => $entry->created_at->toIso8601ZuluString(),
        ];
    }

    private static function stateLabel(?string $code): ?string
    {
        return $code === null ? null : (ServiceRequestState::tryFrom($code)?->label() ?? $code);
    }
}
