<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;

// T-154 | Should | M2 | R1.3, SD-18
// Feature tests skip CSRF checks, so this asserts that the middleware is in the web
// group and on the sign-in routes, then runs it once with that skip switched off.
test('T-154 PreventRequestForgery is in the web middleware group and guards Sign In and Sign Out', function () {
    $kernel = app(Kernel::class);

    expect($kernel->getMiddlewareGroups()['web'])->toContain(PreventRequestForgery::class);

    foreach (['login.store', 'logout'] as $name) {
        expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->toContain('web');
    }

    // Every form on Sign In carries the token.
    $page = html($this->get('/sign-in'));

    expect($page->filter('form')->each(fn (Crawler $form): int => $form->filter('input[name="_token"]')->count()))
        ->each->toBe(1);

    $middleware = new class(app(), app('encrypter')) extends PreventRequestForgery
    {
        protected function runningUnitTests()
        {
            return false;
        }
    };

    $session = app('session')->driver();
    $session->start();

    $post = function (array $input, string $fetchSite) use ($session): Request {
        $request = Request::create('/sign-in', 'POST', $input);
        $request->headers->set('Sec-Fetch-Site', $fetchSite);
        $request->setLaravelSession($session);

        return $request;
    };
    $next = fn (): Response => new Response('passed');

    // A cross-site post without the token is refused (419) ...
    expect(fn () => $middleware->handle($post(['email' => 'riley.requester@example.com'], 'cross-site'), $next))
        ->toThrow(TokenMismatchException::class, 'CSRF token mismatch.');

    // ... and passes with it, or from the same origin (Laravel 13's Sec-Fetch-Site check).
    expect($middleware->handle($post(['_token' => $session->token()], 'cross-site'), $next)->getContent())->toBe('passed')
        ->and($middleware->handle($post([], 'same-origin'), $next)->getContent())->toBe('passed');
})->group('f1');
