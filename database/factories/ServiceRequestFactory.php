<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For unit-level tests only. A factory writes no history, so tests that check
 * history or the invariants build their requests through the actions instead.
 *
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * Define the model's default state: a New, unassigned request.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->requester(),
            'title' => 'Laptop will not connect to the Wi-Fi',
            'description' => 'Since this morning my laptop says it cannot connect to the campus Wi-Fi.',
            'category' => Category::Network,
            'priority' => Priority::Medium,
            'state' => ServiceRequestState::New,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * The state, with the dates that go with it: resolved_at in Resolved and Closed,
     * closed_at in Closed. States after New also need an assigned agent: add assignedTo().
     */
    public function inState(ServiceRequestState $state): static
    {
        return $this->state(fn (array $attributes): array => [
            'state' => $state,
            'resolved_at' => in_array($state, [ServiceRequestState::Resolved, ServiceRequestState::Closed], true) ? now() : null,
            'closed_at' => $state === ServiceRequestState::Closed ? now() : null,
        ]);
    }

    public function assignedTo(User $agent): static
    {
        return $this->state(fn (array $attributes): array => [
            'assigned_agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);
    }
}
