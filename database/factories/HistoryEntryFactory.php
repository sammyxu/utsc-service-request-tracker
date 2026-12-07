<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HistoryEvent;
use App\Enums\Role;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For unit-level tests only. Real entries are written by the three actions, in
 * the transaction of the change they record.
 *
 * @extends Factory<HistoryEntry>
 */
class HistoryEntryFactory extends Factory
{
    /**
     * Define the model's default state: a `created` entry by a requester.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'event' => HistoryEvent::Created,
            'actor_id' => User::factory()->requester(),
            'actor_role' => Role::Requester,
            'from_state' => null,
            'to_state' => 'new',
            'created_at' => now(),
        ];
    }
}
