<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\AvailableActions;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A request as the API shows it (04 API Design, Request Representation): codes
 * with their labels, the people on it, every date (null when unset), the
 * caller's available actions and links. Single-request responses (view,
 * create, assign, transition) add the whole history; list items leave it out.
 * Every other key is always present.
 *
 * @property ServiceRequest $resource
 */
final class ServiceRequestResource extends JsonResource
{
    private bool $withHistory = false;

    /**
     * One request with its history, as view, create, assign and transition return it.
     */
    public static function detail(ServiceRequest $serviceRequest): self
    {
        $serviceRequest->loadMissing([
            'requester',
            'assignedAgent',
            ...array_map(fn (string $relation): string => "history.{$relation}", HistoryEntryResource::RELATIONS),
        ]);

        $resource = new self($serviceRequest);
        $resource->withHistory = true;

        return $resource;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $serviceRequest = $this->resource;

        return [
            'id' => $serviceRequest->id,
            'number' => $serviceRequest->number,
            'title' => $serviceRequest->title,
            'description' => $serviceRequest->description,
            'category' => $serviceRequest->category->value,
            'category_label' => $serviceRequest->category->label(),
            'priority' => $serviceRequest->priority->value,
            'priority_label' => $serviceRequest->priority->label(),
            'state' => $serviceRequest->state->value,
            'state_label' => $serviceRequest->state->label(),
            'requester' => new UserSummaryResource($serviceRequest->requester),
            'assigned_agent' => $serviceRequest->assignedAgent === null ? null : new UserSummaryResource($serviceRequest->assignedAgent),
            'created_at' => self::date($serviceRequest->created_at),
            'updated_at' => self::date($serviceRequest->updated_at),
            'assigned_at' => self::date($serviceRequest->assigned_at),
            'resolved_at' => self::date($serviceRequest->resolved_at),
            'closed_at' => self::date($serviceRequest->closed_at),
            'actions' => self::actions($request->user(), $serviceRequest),
            'links' => [
                'self' => route('api.v1.requests.show', $serviceRequest),
                'history' => route('api.v1.requests.history.index', $serviceRequest),
            ],
            'history' => $this->when($this->withHistory, fn () => HistoryEntryResource::collection($serviceRequest->history)),
        ];
    }

    /**
     * What the caller could do now, as App\Support\AvailableActions decides it for
     * the web and the API alike (from the policy and the lifecycle): a hint for
     * clients, computed in memory. The server checks every call again.
     *
     * @return array{assign_to_me: bool, take_over: bool, transitions: list<array<string, mixed>>}
     */
    private static function actions(mixed $caller, ServiceRequest $serviceRequest): array
    {
        if (! $caller instanceof User) {
            return ['assign_to_me' => false, 'take_over' => false, 'transitions' => []];
        }

        $actions = AvailableActions::for($caller, $serviceRequest);

        return [
            'assign_to_me' => $actions->assignToMe,
            'take_over' => $actions->takeOver,
            'transitions' => array_map(fn (TransitionRule $rule): array => [
                'to_state' => $rule->to->value,
                'to_state_label' => $rule->to->label(),
                'action' => $rule->action,
                'label' => $rule->label,
                'note_required' => $rule->noteRequired,
            ], $actions->transitions),
        ];
    }

    /**
     * UTC ISO 8601 with seconds and Z, or null (03 Domain and Data Design, API Date Format).
     */
    private static function date(?CarbonInterface $at): ?string
    {
        return $at?->toIso8601ZuluString();
    }
}
