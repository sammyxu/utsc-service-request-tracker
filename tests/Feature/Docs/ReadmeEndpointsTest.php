<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\Support\ReadmeTable;
use Tests\Support\RepositoryFiles;

// T-167 | Must | M3 | R7.8, R10.7
// The README's Endpoints table (between the api-endpoints markers) and the
// registered api/* routes must name the same method and path pairs, each once.
// The README writes the request parameter as {id}, documentation notation for
// the routes' {serviceRequest} (04 API Design, Endpoints); HEAD, which Laravel
// adds to every GET, is not listed.
test('T-167 the README endpoint table lists exactly the api routes', function () {
    $rows = ReadmeTable::rows('api-endpoints');

    expect($rows)->not->toBe([])
        ->and(array_keys($rows[0]))->toBe(['Method', 'Path', 'Purpose', 'Who', 'Success', 'Error Codes (Besides 429, 500, 503)']);

    $documented = [];

    foreach ($rows as $row) {
        expect($row['Path'])->toMatch('~^`/api/[^`]+`$~')
            ->and($row['Who'])->toBeIn(['Anyone', 'Signed In', 'Requester', 'Agent', 'Owner or Agent', 'Per the Lifecycle']);

        $documented[] = $row['Method'].' '.str_replace('{id}', '{serviceRequest}', trim($row['Path'], '`/'));
    }

    $registered = [];

    foreach (Router::getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        if (! str_starts_with($route->uri(), 'api/')) {
            continue;
        }

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $registered[] = $method.' '.$route->uri();
        }
    }

    sort($documented);
    sort($registered);

    expect($registered)->not->toBe([])
        ->and($documented)->toBe(array_values(array_unique($documented)))
        ->and($documented)->toBe($registered)
        // The note beside the table, from 04 API Design, Documentation Deliverables.
        ->and(RepositoryFiles::read('README.md'))->toContain('URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19.');
})->group('f7', 'f10');
