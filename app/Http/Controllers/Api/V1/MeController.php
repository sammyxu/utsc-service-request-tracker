<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CurrentUserResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * GET /api/v1/me: who the token belongs to, with their role. It replaces the
 * skeleton's GET /api/user stub.
 */
final class MeController extends Controller
{
    public function show(#[CurrentUser] User $user): CurrentUserResource
    {
        return new CurrentUserResource($user);
    }
}
