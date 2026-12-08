<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Foundation\ArrayMaintenanceMode;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use RuntimeException;

/**
 * The two global guards that refuse a request before the app reads it, set up
 * once for the API and web tests that prove their answers (T-114, T-152).
 */
final class RequestGuards
{
    /**
     * php artisan down with no options: the payload DownCommand writes, held in
     * memory instead of storage/framework/down, which every other test process
     * would also see. The returned mode's deactivate() is php artisan up.
     */
    public static function downForMaintenance(Application $app): MaintenanceMode
    {
        $maintenance = new ArrayMaintenanceMode;
        $app->instance(MaintenanceMode::class, $maintenance);

        $maintenance->activate([
            'except' => $app->make(PreventRequestsDuringMaintenance::class)->getExcludedPaths(),
            'redirect' => null,
            'retry' => null,
            'refresh' => null,
            'secret' => null,
            'status' => 503,
            'template' => null,
        ]);

        return $maintenance;
    }

    /**
     * A Content-Length one byte over PHP's post_max_size, which Laravel's
     * ValidatePostSize refuses with a 413 before anything reads the body.
     */
    public static function contentLengthOverLimit(): string
    {
        $limit = ini_parse_quantity((string) ini_get('post_max_size'));

        if ($limit <= 0) {
            throw new RuntimeException('post_max_size sets no limit, so no body is too large.');
        }

        return (string) ($limit + 1);
    }
}
