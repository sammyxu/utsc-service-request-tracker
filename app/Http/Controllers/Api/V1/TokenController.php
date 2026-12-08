<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\InvalidCredentialsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IssueTokenRequest;
use App\Http\Resources\TokenResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * API tokens: POST /api/v1/tokens exchanges an email and password for an
 * eight-hour Sanctum bearer token, and DELETE /api/v1/tokens/current revokes the
 * token that made the call (SD-06). This and the web SessionController are the
 * only code that sees a password, and neither checks it itself: the framework's
 * guard does, timeboxed (SD-05).
 */
final class TokenController extends Controller
{
    public function store(IssueTokenRequest $request): JsonResponse
    {
        $guard = Auth::guard('web');

        // validate() checks without signing in, and takes the same time whether or
        // not the email belongs to an account, so the reply cannot reveal which do.
        if (! $guard->validate($request->credentials())) {
            $attempted = $guard->getLastAttempted();

            // The user id only if the account exists, and the IP; never the email (SD-21).
            Log::info('auth.failed', [
                'user_id' => $attempted instanceof User ? $attempted->id : null,
                'ip' => $request->ip(),
                'channel' => 'api',
            ]);

            throw new InvalidCredentialsException;
        }

        $user = $guard->getLastAttempted();

        if (! $user instanceof User) {
            throw new LogicException('A validated credential check has no user.');
        }

        $token = $user->createToken(
            $request->deviceName(),
            ['*'],
            now()->addMinutes(Config::integer('sanctum.expiration')),
        );

        Log::info('token.created', ['user_id' => $user->id, 'token_id' => $token->accessToken->id]);

        return (new TokenResource($token, $user))
            ->response()
            ->setStatusCode(201)
            ->header('Cache-Control', 'no-store');
    }

    public function destroy(#[CurrentUser] User $user): Response
    {
        // The token that made this call; Sanctum's guard is bearer-only here.
        $token = $user->currentAccessToken();
        $token->delete();

        Log::info('token.revoked', ['user_id' => $user->id, 'token_id' => $token->id]);

        return response()->noContent();
    }
}
