<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Route;
use RuntimeException;

/**
 * The pages a page-wide rule is checked on, written once so the tests that
 * walk them cannot drift apart: the test-only routes that raise each error page
 * (T-151, T-179), and the real screens on the seeded demo data, signed in as
 * each role with the error pages included (T-179, T-183).
 */
final class Screens
{
    /**
     * Registers a test-only route for each error page that no real URL raises
     * on its own: 403 with the policy's message, 419, 429, a 405 (the other 4xx
     * page), 401, 402, 503, 502 (the other 5xx page) and an unexpected
     * exception (500). The 500 route sits outside the web group, as an
     * exception thrown before the session starts would.
     */
    public static function registerErrorPages(): void
    {
        Route::middleware('web')->group(function (): void {
            Route::get('/test-only/denied', fn () => abort(403, 'Only agents can assign requests.'));
            Route::get('/test-only/page-expired', fn () => abort(419));
            Route::get('/test-only/throttled', fn () => abort(429));
            Route::post('/test-only/post-only', fn () => 'never shown');
            Route::get('/test-only/unavailable', fn () => abort(503));
            Route::get('/test-only/bad-gateway', fn () => abort(502));
            Route::get('/test-only/unauthorized', fn () => abort(401));
            Route::get('/test-only/payment-required', fn () => abort(402));
        });
        Route::get('/test-only/server-error', fn () => throw new RuntimeException('Not for the page'));
    }

    /**
     * Every screen signed in, on the seeded demo data (DatabaseSeeder), as the
     * user it is opened by: each S2 to S7 screen for a requester and an agent, a
     * Closed request for both, and the 403 and 404 pages each role meets.
     *
     * @return array<string, array{0: string, 1: string, 2: int}> name => [email, URI, status]
     */
    public static function signedIn(): array
    {
        $riley = 'riley.requester@example.com';
        $avery = 'avery.agent@example.com';

        return [
            'requester, My Requests' => [$riley, '/requests', 200],
            'requester, New Request' => [$riley, '/requests/new', 200],
            'requester, a resolved request' => [$riley, '/requests/13', 200],
            'requester, a closed request' => [$riley, '/requests/1', 200],
            'requester, Confirm Resolution' => [$riley, '/requests/13/transitions/closed', 200],
            'requester, the 403 page' => [$riley, '/requests/15/assignee/take-over', 403],
            'requester, the 404 page' => [$riley, '/requests/2', 404],
            'agent, Request Queue' => [$avery, '/requests', 200],
            'agent, Request Queue filtered' => [$avery, '/requests?state=new&assigned=unassigned', 200],
            'agent, an unassigned request' => [$avery, '/requests/19', 200],
            'agent, a request in progress' => [$avery, '/requests/16', 200],
            'agent, another agent\'s request' => [$avery, '/requests/15', 200],
            'agent, a closed request' => [$avery, '/requests/1', 200],
            'agent, Close Request' => [$avery, '/requests/10/transitions/closed', 200],
            'agent, Take Over' => [$avery, '/requests/15/assignee/take-over', 200],
            'agent, the 403 page' => [$avery, '/requests/new', 403],
            'agent, the 404 page' => [$avery, '/no-such-page', 404],
        ];
    }
}
