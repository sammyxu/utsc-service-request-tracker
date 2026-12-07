<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * GET /up: a plain JSON health check. Laravel's own health page loads
 * assets from a CDN, which the Content Security Policy blocks.
 */
final class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'up']);
    }
}
