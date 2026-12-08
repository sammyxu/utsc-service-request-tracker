<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\LimiterKey;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route as Router;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\PageShell;

/*
| Sign In and Sign Out in the browser (F01, S1). Users come from the factory,
| whose password is "password". Feature tests skip the CSRF check; T-154
| covers it.
|
| A test that renders the page after a failed post reads the errors from the
| page first: the session is stored as JSON, and a session assertion between
| two requests makes the next request lose the error bag (a test-only effect).
*/

// T-130 | Must | M2 | R1.1, R1.10, RC.9
test('T-130 the sign in page has its heading, labelled fields and button, and no register or password reset', function () {
    $page = html($this->get('/sign-in')->assertOk());
    $form = $page->filter('#email')->closest('form');

    expect($page->filter('html')->attr('lang'))->toBe('en-CA')
        ->and($page->filter('title')->text())->toBe('Sign In | Campus IT Service Request Tracker')
        ->and($page->filter('h1')->each(fn (Crawler $heading): string => $heading->text()))->toBe(['Sign In'])
        ->and($page->filter('main')->text())->toContain('Sign in to submit and follow IT service requests.')
        ->and($page->filter('main')->text())->toContain('This demo uses local accounts. A campus deployment would use UTORid sign-in instead.');

    expect($page->filter('label[for="email"]')->text())->toBe('Email Address')
        ->and($page->filter('#email')->attr('type'))->toBe('email')
        ->and($page->filter('#email')->attr('autocomplete'))->toBe('username')
        ->and($page->filter('label[for="password"]')->text())->toBe('Password')
        ->and($page->filter('#password')->attr('type'))->toBe('password')
        ->and($page->filter('#password')->attr('autocomplete'))->toBe('current-password');

    expect($form?->attr('method'))->toBe('POST')
        ->and($form?->attr('action'))->toBe(route('login.store'))
        ->and($form?->attr('novalidate'))->not->toBeNull()
        ->and($form?->filter('button[type="submit"]')->text())->toBe('Sign In');

    // No way to register, reset a password or be remembered.
    expect($page->text())->not->toContain('Register')
        ->and($page->text())->not->toContain('Forgot')
        ->and($page->text())->not->toContain('Remember')
        ->and($page->filter('input[name="remember"]')->count())->toBe(0)
        ->and(Router::has('register'))->toBeFalse()
        ->and(Router::has('password.request'))->toBeFalse()
        ->and(Router::has('password.reset'))->toBeFalse();
})->group('f1');

// T-131 | Must | M2 | R1.1, R1.4
test('T-131 requesters land on My Requests and agents on Request Queue, with their name and role in the header', function (string $role, string $label, string $heading) {
    $user = User::factory()->{$role}()->create();

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/requests');

    $this->assertAuthenticatedAs($user);

    $page = html($this->get('/requests')->assertOk());

    expect($page->filter('h1')->text())->toBe($heading)
        ->and($page->filter('title')->text())->toBe("{$heading} | Campus IT Service Request Tracker")
        ->and(visibleText($page->filter('header')))->toContain("{$user->name} | {$label}");
})->with([
    'a requester' => ['requester', 'Requester', 'My Requests'],
    'an agent' => ['agent', 'Agent', 'Request Queue'],
])->group('f1');

// T-131 | Must | M2 | R1.1, R1.4
test('T-131 a padded mixed-case email signs in, and a signed-in user who opens Sign In goes to their home page', function () {
    $user = User::factory()->requester()->create();

    $this->post('/sign-in', ['email' => '  '.strtoupper($user->email).' ', 'password' => 'password'])
        ->assertRedirect('/requests');

    $this->assertAuthenticatedAs($user);

    $this->get('/sign-in')->assertRedirect('/requests');
    $this->get('/')->assertRedirect('/sign-in');
})->group('f1');

// T-132 | Must | M2 | R1.2
test('T-132 a wrong password and an unknown email get the same message on Email Address, keeping the email and clearing the password', function () {
    $user = User::factory()->requester()->create();

    // The messages a failed attempt shows: in the error summary and beside each field.
    $messagesOn = fn (Crawler $page): array => [
        'summary' => $page->filter('.error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]),
        'fields' => $page->filter('.field__error')->each(fn (Crawler $error): array => [$error->attr('id'), $error->text()]),
    ];

    $this->from('/sign-in')->post('/sign-in', ['email' => $user->email, 'password' => 'not-the-password'])
        ->assertRedirect('/sign-in');

    // Only the email is kept; the password is never flashed.
    expect(session('_old_input'))->toBe(['email' => $user->email]);
    $this->assertGuest();

    $page = html($this->get('/sign-in')->assertOk());
    $email = $page->filter('#email');

    expect($page->filter('title')->text())->toBe('Error: Sign In | Campus IT Service Request Tracker')
        ->and($page->filter('.error-summary[role="alert"] h2')->text())->toBe('There Is a Problem')
        ->and($messagesOn($page))->toBe([
            'summary' => [['#email', 'Your email address or password is incorrect.']],
            'fields' => [['email-error', 'Error: Your email address or password is incorrect.']],
        ])
        ->and($email->attr('value'))->toBe($user->email)
        ->and($email->attr('aria-invalid'))->toBe('true')
        ->and($email->attr('aria-describedby'))->toBe('email-error')
        ->and($page->filter('#password')->attr('value'))->toBeNull()
        ->and($page->filter('#password')->attr('aria-invalid'))->toBeNull();

    // An unknown email: the same messages, so the page never says whether an account exists.
    $this->from('/sign-in')->post('/sign-in', ['email' => 'nobody@example.com', 'password' => 'not-the-password'])
        ->assertRedirect('/sign-in');

    $this->assertGuest();

    $unknownEmailPage = html($this->get('/sign-in')->assertOk());

    expect($messagesOn($unknownEmailPage))->toBe($messagesOn($page))
        ->and($unknownEmailPage->filter('#email')->attr('value'))->toBe('nobody@example.com');

    // Positive control: the right password signs in.
    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/requests');
    $this->assertAuthenticatedAs($user);
})->group('f1');

// T-132 | Must | M2 | R1.2
test('T-132 an email or password sent as an array gets its field message, never a 500', function () {
    $this->from('/sign-in')->post('/sign-in', ['email' => ['riley.requester@example.com'], 'password' => ['password']])
        ->assertRedirect('/sign-in');

    // The array is not echoed back into the field.
    $page = html($this->get('/sign-in')->assertOk());

    expect($page->filter('#email')->attr('value'))->toBe('')
        ->and($page->filter('.error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([
            ['#email', 'Enter an email address in the correct format, like name@example.com.'],
            ['#password', 'Enter your password.'],
        ]);

    // One message per field, never two.
    $this->post('/sign-in', ['email' => ['riley.requester@example.com'], 'password' => ['password']])
        ->assertSessionHasErrors([
            'email' => 'Enter an email address in the correct format, like name@example.com.',
            'password' => 'Enter your password.',
        ]);

    expect(session('errors')->getBag('default')->count())->toBe(2);

    // A field that breaks two rules shows only the first rule's message.
    $this->post('/sign-in', ['email' => str_repeat('x', 300), 'password' => 'not-the-password'])
        ->assertSessionHasErrors(['email' => 'Enter an email address in the correct format, like name@example.com.']);

    expect(session('errors')->getBag('default')->get('email'))->toBe(['Enter an email address in the correct format, like name@example.com.']);
})->group('f1');

// T-132 | Must | M2 | R1.2
test('T-132 empty fields each get their message in the error summary and beside the field', function () {
    $this->from('/sign-in')->post('/sign-in', ['email' => '   ', 'password' => ''])
        ->assertRedirect('/sign-in');

    $page = html($this->get('/sign-in'));

    expect($page->filter('.error-summary a')->each(fn (Crawler $link): string => $link->text()))->toBe(['Enter your email address.', 'Enter your password.'])
        ->and($page->filter('#email-error')->text())->toBe('Error: Enter your email address.')
        ->and($page->filter('#password-error')->text())->toBe('Error: Enter your password.')
        ->and($page->filter('#password')->attr('aria-invalid'))->toBe('true')
        ->and($page->filter('#password')->attr('aria-describedby'))->toBe('password-error');
})->group('f1');

// T-133 | Should | M2 | R1.2
test('T-133 the sixth attempt in a minute is refused even with the right password, and no limiter key holds the email, the IP or an MD5 value', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $user = User::factory()->requester()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/sign-in', ['email' => $user->email, 'password' => 'not-the-password'])
            ->assertSessionHasErrors(['email' => 'Your email address or password is incorrect.']);
    }

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/sign-in')
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.']);

    $this->assertGuest();

    // The limiter keys are HMAC-SHA-256 digests under the app key: no email, no IP and no
    // 32-character MD5 value, which is what Laravel's own key hashing would leave.
    $keys = array_keys(Cache::store('array')->getStore()->all());

    expect($keys)->toContain('sign-in:email-ip:'.hash_hmac('sha256', $user->email.'|127.0.0.1', (string) config('app.key')))
        ->and($keys)->toContain('sign-in:ip:'.hash_hmac('sha256', '127.0.0.1', (string) config('app.key')));

    foreach ($keys as $key) {
        expect($key)->not->toContain($user->email)
            ->and($key)->not->toContain('127.0.0.1')
            ->and($key)->not->toMatch('/(?<![0-9a-f])[0-9a-f]{32}(?![0-9a-f])/');
    }

    // The wait is one second at the end of the minute, and nothing is locked once it is over.
    $this->travel(59)->seconds();

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 1 second.']);

    $this->travel(1)->seconds();

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/requests');
    $this->assertAuthenticatedAs($user);
})->group('f1');

// T-133 | Should | M2 | R1.2
test('T-133 more than 20 attempts a minute from one IP address are refused, whatever the email', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $user = User::factory()->requester()->create();

    foreach (range(1, 20) as $attempt) {
        $this->post('/sign-in', ['email' => "nobody{$attempt}@example.com", 'password' => 'not-the-password'])
            ->assertSessionHasErrors(['email' => 'Your email address or password is incorrect.']);
    }

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.']);

    $this->assertGuest();

    // Another IP address is not affected.
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
        ->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/requests');
})->group('f1');

// T-133 | Should | M2 | R1.2
test('T-133 an email sent as anything but a string counts as an empty email for the limiter', function () {
    $this->travelTo('2026-12-01 14:00:00');

    foreach (range(1, 5) as $attempt) {
        $this->post('/sign-in', ['email' => ["first{$attempt}@example.com"], 'password' => 'not-the-password'])
            ->assertSessionHasErrors(['email' => 'Enter an email address in the correct format, like name@example.com.']);
    }

    expect(array_keys(Cache::store('array')->getStore()->all()))
        ->toContain('sign-in:email-ip:'.LimiterKey::digest('|127.0.0.1'));

    // A sixth array, and a sixth empty email, share that key and are refused.
    $this->post('/sign-in', ['email' => ['another@example.com'], 'password' => 'not-the-password'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.']);

    $this->post('/sign-in', ['email' => '', 'password' => 'not-the-password'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.']);
})->group('f1');

// T-134 | Should | M2 | R1.3
test('T-134 Sign Out is a POST only, ends the session and shows "You have signed out."', function () {
    $user = User::factory()->requester()->create();
    $cookie = (string) config('session.cookie');

    $this->actingAs($user)->get('/sign-out')->assertStatus(405);
    $this->assertAuthenticatedAs($user);

    // A signed-in session holding a marker.
    $this->withSession(['marker' => 'kept'])->get('/requests')->assertOk();
    $before = session()->getId();
    $tokenBefore = session()->token();

    // Control: a request that carries the session cookie keeps the session id, its data and its token.
    $this->withCookie($cookie, $before)->get('/requests')->assertOk();
    expect(session()->getId())->toBe($before)
        ->and(session('marker'))->toBe('kept')
        ->and(session()->token())->toBe($tokenBefore);

    $response = $this->withCookie($cookie, $before)->post('/sign-out');

    // Read the token before any session assertion: those restart the session, which issues
    // a token whenever there is none and would hide a missing regenerateToken().
    $tokenAfter = session()->token();

    $response->assertRedirect('/sign-in')
        ->assertSessionHas('information', 'You have signed out.');

    $this->assertGuest();

    // invalidate() empties the session under a new id, then regenerateToken() issues a new
    // CSRF token (invalidate() alone leaves none).
    expect(session()->getId())->not->toBe($before)
        ->and(session('marker'))->toBeNull()
        ->and($tokenAfter)->toBeString()->toHaveLength(40)->not->toBe($tokenBefore);

    expect(html($this->get('/sign-in'))->filter('main')->text())->toContain('Information: You have signed out.');

    $this->get('/requests')->assertRedirect('/sign-in');
})->group('f1');

// T-134 | Should | M2 | R1.3
test('T-134 signing in changes the session id and the CSRF token, and a posted remember sets no remember cookie or token', function () {
    $user = User::factory()->requester()->create();
    $cookie = (string) config('session.cookie');

    $this->get('/sign-in');
    $before = session()->getId();
    $tokenBefore = session()->token();

    // Control: a request that carries the session cookie keeps its session id.
    $this->withCookie($cookie, $before)->get('/sign-in');
    expect(session()->getId())->toBe($before);

    // There is no Remember Me, so a remember field posted anyway is ignored (SD-03, D-20).
    $response = $this->withCookie($cookie, $before)
        ->post('/sign-in', ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->assertRedirect('/requests');

    $cookieNames = array_map(fn ($sent): string => $sent->getName(), $response->headers->getCookies());

    expect(session()->getId())->not->toBe($before)
        ->and(session()->token())->not->toBe($tokenBefore)
        ->and($cookieNames)->toContain($cookie)
        ->and(array_filter($cookieNames, fn (string $name): bool => str_starts_with($name, 'remember_')))->toBe([]);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'remember_token' => null]);
})->group('f1');

// T-134 | Should | M2 | R1.3, SD-26
test('T-134 no request deletes sessions: the cleanup lottery is off and expired sessions are collected hourly by the scheduler', function () {
    // A cleanup inside a request could delete the expired session that request
    // is about to save, losing its flashed message and return URL.
    expect(config('session.lottery'))->toBe([0, 100]);

    $this->artisan('schedule:list')
        ->expectsOutputToContain('0 * * * *  php artisan session:garbage-collect')
        ->assertSuccessful();
})->group('f1');

// T-134 | Should | M2 | R1.3, SD-26
test('T-134 the session lasts 60 idle minutes, is encrypted, HttpOnly and SameSite Lax, secure outside local and testing, and its cookie ends with the browser', function () {
    expect(config('session.lifetime'))->toBe(60)
        ->and(config('session.encrypt'))->toBeTrue()
        ->and(config('session.expire_on_close'))->toBeTrue()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.secure'))->toBeFalse();

    // The secure flag follows APP_ENV, read when the config file is loaded.
    $secureIn = function (string $environment): mixed {
        $previous = $_SERVER['APP_ENV'] ?? null;
        $_SERVER['APP_ENV'] = $environment;

        try {
            return (require config_path('session.php'))['secure'];
        } finally {
            if ($previous === null) {
                unset($_SERVER['APP_ENV']);
            } else {
                $_SERVER['APP_ENV'] = $previous;
            }
        }
    };

    expect($secureIn('production'))->toBeTrue()
        ->and($secureIn('staging'))->toBeTrue()
        ->and($secureIn('local'))->toBeFalse()
        ->and($secureIn('testing'))->toBeFalse();

    // No Expires or Max-Age: the cookie ends when the browser closes.
    $response = $this->get('/sign-in');
    $sessionCookies = array_values(array_filter(
        $response->headers->getCookies(),
        fn ($sent): bool => $sent->getName() === config('session.cookie'),
    ));

    expect($sessionCookies)->toHaveCount(1)
        ->and($sessionCookies[0]->getExpiresTime())->toBe(0)
        ->and($sessionCookies[0]->isHttpOnly())->toBeTrue()
        ->and($sessionCookies[0]->getSameSite())->toBe('lax')
        ->and((string) $sessionCookies[0])->not->toContain('expires=')
        ->and((string) $sessionCookies[0])->not->toContain('Max-Age');
})->group('f1');

// T-135 | Must | M2 | R1.3, RG.8
test('T-135 guests are sent to Sign In from every protected page with "Sign in to continue."', function () {
    // Every GET page in the web group behind the auth middleware, with any parameter filled in.
    $pages = [];

    foreach (Router::getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        $middleware = $route->gatherMiddleware();

        if (in_array('GET', $route->methods(), true) && in_array('web', $middleware, true) && in_array('auth', $middleware, true)) {
            $pages[] = '/'.preg_replace('~\{\w+\??\}~', '1', $route->uri());
        }
    }

    expect($pages)->toContain('/requests');

    foreach ($pages as $page) {
        $this->get($page)
            ->assertRedirect('/sign-in')
            ->assertSessionHas('information', 'Sign in to continue.');

        $this->assertGuest();
    }

    expect(html($this->get('/sign-in'))->filter('main')->text())->toContain('Information: Sign in to continue.');
})->group('f1');

// T-135 | Must | M2 | R1.3, RG.8
test('T-135 after signing in, a guest goes back to the page they asked for', function () {
    $user = User::factory()->requester()->create();

    // Not /requests itself, which is also where Sign In goes when no page was asked for.
    $this->get('/requests?page=2')->assertRedirect('/sign-in');

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/requests?page=2');
})->group('f1');

// T-135 | Must | M2 | R1.3, RG.8
test('T-135 a form posted after the session ended goes to Sign In with the session-ended message, then back to its page', function () {
    $user = User::factory()->requester()->create();

    // A page other than /requests itself, the default after Sign In.
    $this->from('/requests?state=new')->post('/sign-out')
        ->assertRedirect('/sign-in')
        ->assertSessionHas('information', 'Your session ended, so your last change was not saved. Sign in, then try again.');

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/requests?state=new');
})->group('f1');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
// Sign In is on the minimal layout (Tests\Support\PageShell checks the shell):
// signed out, so no navigation, user block, CSRF meta tag or time-out dialog,
// and submit-once.js and focus-on-load.js load as on every page. The one
// message block comes first in <main>, before the H1.
test('T-151 the sign in page shell is in place, with the Demo Accounts panel, an error summary or an information message', function (bool $panel, ?string $arrival, string $title, ?string $firstInMain) {
    // Arrive first: outside the testing environment the CSRF check would refuse these posts.
    if ($arrival === 'failed') {
        $this->from('/sign-in')->post('/sign-in', ['email' => '', 'password' => '']);
    } elseif ($arrival === 'signed out') {
        $this->actingAs(User::factory()->requester()->create())->post('/sign-out');
    }

    config(['demo.show_accounts' => $panel]);
    $this->app->detectEnvironment(fn (): string => 'local');

    $response = $this->get('/sign-in');

    PageShell::assert($response, 200, $title, null);

    $page = html($response);

    expect($page->filter('header nav, header form, meta[name="csrf-token"], #session-timeout'))->toHaveCount(0)
        ->and($page->filter('script[type="module"]')->each(fn (Crawler $script): string => (string) $script->attr('src')))->toBe([asset('js/submit-once.js'), asset('js/focus-on-load.js')])
        ->and($page->filter('main')->attr('class'))->toBe('main main--sign-in')
        ->and($page->filter('main > *')->first()->attr('class'))->toBe($firstInMain ?? null)
        ->and($page->filter('main .demo-accounts'))->toHaveCount($panel ? 1 : 0)
        ->and($page->filter('main .message, main .error-summary'))->toHaveCount($firstInMain === null ? 0 : 1);
})->with([
    'without the panel' => [false, null, 'Sign In', null],
    'with the panel' => [true, null, 'Sign In', null],
    'with an error summary' => [true, 'failed', 'Error: Sign In', 'error-summary'],
    'with an information message' => [true, 'signed out', 'Sign In', 'message message--information'],
])->group('f1', 'f3', 'f10');
