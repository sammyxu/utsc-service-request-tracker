<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Requests\Support;

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Arrangement for the submit, view and list tests in this folder (06 Test
 * Strategy, Submitting, Viewing and Listing Requests). Requests are always
 * built through the M1 actions, by way of the helpers in tests/Pest.php, so
 * every request has the history and dates the real commands give it.
 *
 * A class rather than global functions, so its names cannot clash with
 * helpers that other test files declare.
 */
final class Arrange
{
    /**
     * The list endpoint's absolute URL, as pagination links write it in tests.
     */
    public const LIST_URL = 'http://localhost/api/v1/requests';

    /**
     * A valid POST /api/v1/requests body, with some fields replaced.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function body(array $overrides = []): array
    {
        return [
            'title' => 'Printer on the third floor jams',
            'description' => 'The printer by room 310 jams on every second page since Monday.',
            'category' => 'hardware',
            'priority' => 'medium',
            ...$overrides,
        ];
    }

    /**
     * A valid body without one field.
     *
     * @return array<string, mixed>
     */
    public static function bodyWithout(string $field): array
    {
        return Arr::except(self::body(), $field);
    }

    /**
     * A request the requester submitted, moved to this state through the actions:
     * the agent starts work (which assigns it to them), puts it on hold, or
     * resolves it, and the requester confirms the resolution to close it.
     */
    public static function requestIn(ServiceRequestState $state, User $requester, User $agent, string $title = 'Laptop will not connect to the Wi-Fi'): ServiceRequest
    {
        $serviceRequest = submitRequest($requester, $title);

        if ($state === ServiceRequestState::New) {
            return $serviceRequest;
        }

        transition($serviceRequest, $agent, ServiceRequestState::InProgress);

        return match ($state) {
            ServiceRequestState::InProgress => $serviceRequest,
            ServiceRequestState::OnHold => transition($serviceRequest, $agent, ServiceRequestState::OnHold, 'Waiting for a replacement part.'),
            ServiceRequestState::Resolved => transition($serviceRequest, $agent, ServiceRequestState::Resolved, 'Replaced the network card.'),
            ServiceRequestState::Closed => transition(
                transition($serviceRequest, $agent, ServiceRequestState::Resolved, 'Replaced the network card.'),
                $requester,
                ServiceRequestState::Closed,
            ),
        };
    }

    /**
     * A person as a request shows them ({id, name, role}), with their email only
     * when an agent is asking (04 API Design, Field Rules).
     *
     * @return array<string, int|string>
     */
    public static function person(User $person, bool $agentCaller): array
    {
        $summary = ['id' => $person->id, 'name' => $person->name, 'role' => $person->role->value];

        return $agentCaller ? [...$summary, 'email' => $person->email] : $summary;
    }

    /**
     * The ids of a list response's items, in the order the API returned them.
     *
     * @param  array<array-key, mixed>|null  $data
     * @return list<int>
     */
    public static function ids(?array $data): array
    {
        return array_values(array_map(
            fn (mixed $item): int => is_array($item) && is_int($item['id'] ?? null) ? $item['id'] : 0,
            $data ?? [],
        ));
    }

    /**
     * A JSON value with every object's keys sorted, so two bodies can be compared
     * exactly with toBe() (same keys, same values, same types) whatever order the
     * keys were written in. Lists keep their order.
     */
    public static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $sorted = array_map(self::canonical(...), $value);

        if (! array_is_list($sorted)) {
            ksort($sorted);
        }

        return $sorted;
    }
}
