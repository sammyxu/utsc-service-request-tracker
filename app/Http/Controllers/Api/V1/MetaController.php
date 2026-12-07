<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MetaResource;
use App\Lifecycle\Lifecycle;

/**
 * GET /api/v1/meta: the codes a client needs to build its own forms and buttons
 * (states, lifecycle rules, categories, priorities and roles), the same for
 * every caller. The rules are the lifecycle's own, never a copy.
 */
final class MetaController extends Controller
{
    public function show(): MetaResource
    {
        return new MetaResource(Lifecycle::rules());
    }
}
