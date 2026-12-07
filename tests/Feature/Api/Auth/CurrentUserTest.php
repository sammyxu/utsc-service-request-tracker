<?php

declare(strict_types=1);

use App\Models\User;

// T-076 | Should | M3 | R7.13
// GET /api/v1/me is the same user object as the token response: exactly these five
// keys, so no password, remember token or hash can slip in.
test('T-076 GET /api/v1/me returns the id, name, email, role and role label of the caller', function (string $role, string $roleLabel) {
    $user = User::factory()->{$role}()->create();

    $response = apiAs($user)->getJson('/api/v1/me');

    $response->assertOk()->assertExactJson([
        'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'role_label' => $roleLabel,
        ],
    ]);

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and(array_keys($response->json('data')))->toBe(['id', 'name', 'email', 'role', 'role_label']);
})->with([
    'a requester' => ['requester', 'Requester'],
    'an agent' => ['agent', 'Agent'],
])->group('f7');
