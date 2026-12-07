<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * POST /session/keep-alive: Stay Signed In on the session time-out warning (S9,
 * D-32). Any request the auth middleware lets through refreshes the session's
 * idle timer, so this only answers 204, never cached. A guest is refused by the
 * auth middleware (401 for the script's JSON request), so a session that has
 * already ended is never extended.
 */
final class KeepAliveController extends Controller
{
    public function store(): Response
    {
        return response()->noContent()->header('Cache-Control', 'no-store');
    }
}
