<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Symfony\Component\DomCrawler\Crawler;

/*
| SD-27's trusted hosts ($middleware->trustHosts() in bootstrap/app.php).
| Outside local and testing, Laravel trusts only APP_URL's host and its
| subdomains, so a request naming any other Host is refused with a 400 before a
| link, redirect or Location header can be built from that host. The host list
| is a static of Symfony's Request, which Tests\TestCase clears as each test
| ends, so every test starts with it empty.
*/

beforeEach(function () {
    config(['app.url' => 'https://requests.example.com']);
});

// T-178 | Could | M1 | R2.7, SD-27
test('T-178 outside local and testing only the APP_URL host and its subdomains are trusted', function (string $environment) {
    $this->app->detectEnvironment(fn (): string => $environment);

    // APP_URL's host and any subdomain of it are answered as usual.
    foreach (['requests.example.com', 'help.requests.example.com'] as $host) {
        $this->get("http://{$host}/sign-in")->assertOk();
        $this->get("http://{$host}/requests")->assertRedirect("http://{$host}/sign-in");
        $this->getJson("http://{$host}/up")->assertOk()->assertExactJson(['status' => 'up']);
    }

    // Any other host is refused everywhere, the health check included, and no
    // answer names it or redirects to it: a guest on a protected page is not sent
    // to that host's Sign In. The web gets the 4xx fallback page, the API http_error.
    foreach (['attacker.example.net', 'requests.example.com.attacker.example.net', 'myrequests.example.com'] as $host) {
        $page = $this->get("http://{$host}/sign-in");
        $protected = $this->get("http://{$host}/requests");
        $api = $this->getJson("http://{$host}/api/v1/requests");
        $health = $this->getJson("http://{$host}/up");

        $page->assertStatus(400);
        $protected->assertStatus(400);

        $crawler = html($page);

        expect($crawler->filter('title')->text())->toBe('Request Not Completed | Campus IT Service Request Tracker')
            ->and($crawler->filter('main .eyebrow')->text())->toBe('Error 400')
            ->and($crawler->filter('h1')->text())->toBe('We Could Not Complete That Action')
            ->and($crawler->filter('main .reference code')->text())->toBe($page->headers->get('X-Correlation-ID'));

        expect($api)->toBeApiError(400, 'http_error', 'The request could not be completed (400 Bad Request).')
            ->and($health)->toBeApiError(400, 'http_error', 'The request could not be completed (400 Bad Request).');

        foreach ([$page, $protected, $api, $health] as $response) {
            expect((string) $response->getContent())->not->toContain($host)
                ->and($response->headers->has('Location'))->toBeFalse();
        }
    }
})->with([
    'production' => 'production',
    'staging' => 'staging',
])->group('f2');

// T-178 | Could | M1 | R2.7, SD-27
// Positive control: in local and testing no host list is set, so the app answers
// whatever Host the browser sends (localhost, 127.0.0.1 or a Docker host name),
// and builds its redirects from it: what the guard stops everywhere else.
test('T-178 in local and testing any host is answered', function (string $environment) {
    $this->app->detectEnvironment(fn (): string => $environment);

    $responses = [
        $this->get('http://attacker.example.net/sign-in'),
        $this->getJson('http://attacker.example.net/up'),
        $this->getJson('http://127.0.0.1/api/v1/requests'),
    ];

    expect(array_map(fn (TestResponse $response): int => $response->status(), $responses))->toBe([200, 200, 401])
        ->and(html($responses[0])->filter('h1')->each(fn (Crawler $h1): string => $h1->text()))->toBe(['Sign In'])
        ->and(Request::getTrustedHosts())->toBe([]);

    $this->get('http://attacker.example.net/requests')->assertRedirect('http://attacker.example.net/sign-in');
})->with([
    'local' => 'local',
    'testing' => 'testing',
])->group('f2');
