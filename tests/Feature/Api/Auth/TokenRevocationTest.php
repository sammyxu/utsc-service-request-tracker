<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

// T-078 | Must | M3 | R7.12, R7.6
// DELETE /api/v1/tokens/current revokes only the token that made the call: 204 with
// no body, then that token gets 401. The same account's other token still works,
// and so did the revoked one until it was revoked.
test('T-078 DELETE /api/v1/tokens/current returns 204 and the revoked token then gets 401', function () {
    $avery = User::factory()->agent()->create(['password' => 'demo-password']);

    $issue = fn (string $deviceName): string => $this->postJson('/api/v1/tokens', [
        'email' => $avery->email,
        'password' => 'demo-password',
        'device_name' => $deviceName,
    ])->assertCreated()->json('data.token');

    $laptop = $issue('laptop');
    $script = $issue('nightly-script');

    withBearer($laptop)->getJson('/api/v1/me')->assertOk();

    $response = withBearer($laptop)->deleteJson('/api/v1/tokens/current');

    $response->assertNoContent();

    expect($response->getContent())->toBe('')
        ->and(DB::table('personal_access_tokens')->pluck('name')->all())->toBe(['nightly-script']);

    expect(withBearer($laptop)->getJson('/api/v1/me'))->toBeApiError(
        401,
        'unauthenticated',
        'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.',
    );

    // Revoking it again is a 401 too: the token no longer exists.
    expect(withBearer($laptop)->deleteJson('/api/v1/tokens/current'))->toBeApiError(401, 'unauthenticated');

    // Positive control: the account's other token is untouched.
    withBearer($script)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $avery->id);
})->group('f7');
