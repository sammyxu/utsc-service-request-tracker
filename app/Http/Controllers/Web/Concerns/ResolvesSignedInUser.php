<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Concerns;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

/**
 * The signed-in user, typed. The auth middleware guards every web route that
 * uses it, so a missing user means the session ended mid-request: Sign In.
 */
trait ResolvesSignedInUser
{
    protected function signedInUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
