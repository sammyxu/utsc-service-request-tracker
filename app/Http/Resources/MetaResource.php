<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\TransitionRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The reference data GET /api/v1/meta returns (04 API Design, The /me and /meta
 * Endpoints): the states, the lifecycle's transition rules, and the category,
 * priority and role codes, each with its label. Everything comes from the enums
 * and the rules this resource is given, Lifecycle::rules(), so it follows
 * whichever lifecycle is in force; the shape itself is fixed.
 *
 * @property list<TransitionRule> $resource
 */
final class MetaResource extends JsonResource
{
    /**
     * @return array{
     *     states: list<array{code: string, label: string, final: bool}>,
     *     transitions: list<array{from_state: string, to_state: string, role: string, action: string, label: string, note_required: bool, assigned_agent_only: bool, assigns_if_unassigned: bool}>,
     *     categories: list<array{code: string, label: string}>,
     *     priorities: list<array{code: string, label: string}>,
     *     roles: list<array{code: string, label: string}>,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'states' => array_map(fn (ServiceRequestState $state): array => [
                'code' => $state->value,
                'label' => $state->label(),
                'final' => $state->isFinal(),
            ], ServiceRequestState::cases()),
            'transitions' => array_map(fn (TransitionRule $rule): array => [
                'from_state' => $rule->from->value,
                'to_state' => $rule->to->value,
                'role' => $rule->role->value,
                'action' => $rule->action,
                'label' => $rule->label,
                'note_required' => $rule->noteRequired,
                'assigned_agent_only' => $rule->assignedAgentOnly,
                'assigns_if_unassigned' => $rule->assignsIfUnassigned,
            ], $this->resource),
            'categories' => array_map(
                fn (Category $category): array => ['code' => $category->value, 'label' => $category->label()],
                Category::cases(),
            ),
            'priorities' => array_map(
                fn (Priority $priority): array => ['code' => $priority->value, 'label' => $priority->label()],
                Priority::cases(),
            ),
            'roles' => array_map(
                fn (Role $role): array => ['code' => $role->value, 'label' => $role->label()],
                Role::cases(),
            ),
        ];
    }
}
