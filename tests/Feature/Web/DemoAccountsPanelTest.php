<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Symfony\Component\DomCrawler\Crawler;

/*
| The Demo Accounts panel on Sign In (D-24, S1): shown only when
| config('demo.show_accounts') is true AND the environment is local.
*/

// T-157 | Should | M2 | R1.7
test('T-157 the Demo Accounts panel is hidden unless the flag is on and the environment is local', function (bool $flag, string $environment) {
    config(['demo.show_accounts' => $flag]);
    $this->app->detectEnvironment(fn (): string => $environment);

    $page = html($this->get('/sign-in')->assertOk());

    expect($page->filter('h2')->each(fn (Crawler $heading): string => $heading->text()))->not->toContain('Demo Accounts')
        ->and($page->filter('.demo-accounts')->count())->toBe(0)
        ->and((string) $this->get('/sign-in')->getContent())->not->toContain('demo-password')
        ->and($page->filter('form')->count())->toBe(1)
        // The environment banner follows the same two guards.
        ->and($page->filter('header .environment-banner'))->toHaveCount(0);
})->with([
    'flag off, local' => [false, 'local'],
    'flag on, testing' => [true, 'testing'],
    'flag on, production' => [true, 'production'],
    'flag on, staging' => [true, 'staging'],
])->group('f1');

// T-157 | Should | M2 | R1.7
test('T-157 locally with the flag on, the panel lists the four accounts in seed order, and each button signs in through POST /sign-in', function () {
    config(['demo.show_accounts' => true]);
    $this->app->detectEnvironment(fn (): string => 'local');
    $this->seed(DatabaseSeeder::class);

    $page = html($this->get('/sign-in')->assertOk());
    $panel = $page->filter('.demo-accounts');

    expect($panel->filter('h2')->text())->toBe('Demo Accounts')
        ->and($panel->attr('aria-labelledby'))->toBe($panel->filter('h2')->attr('id'))
        ->and($panel->filter('p')->first()->text())->toBe('Shown only in local environments. All accounts and data are fictional.')
        ->and($panel->filter('h3')->each(fn (Crawler $heading): string => visibleText($heading)))->toBe([
            'Riley Requester | Requester',
            'Robin Requester | Requester',
            'Avery Agent | Agent',
            'Alex Agent | Agent',
        ])
        ->and($panel->filter('h3 + p')->each(fn (Crawler $line): string => visibleText($line)))->toBe([
            'riley.requester@example.com | Password: demo-password',
            'robin.requester@example.com | Password: demo-password',
            'avery.agent@example.com | Password: demo-password',
            'alex.agent@example.com | Password: demo-password',
        ])
        // The environment banner shows with the panel.
        ->and(visibleText($page->filter('header')))->toContain('Demo environment | All people and requests are fictional');

    expect($panel->filter('form button')->each(fn (Crawler $button): string => $button->text()))->toBe([
        'Sign In as Riley Requester',
        'Sign In as Robin Requester',
        'Sign In as Avery Agent',
        'Sign In as Alex Agent',
    ]);

    // Outside the testing environment the CSRF check runs, so each button is pressed as a
    // browser would: its form's own fields, token included, posted to its action.
    $accounts = [
        ['riley.requester@example.com', 'requester'],
        ['robin.requester@example.com', 'requester'],
        ['avery.agent@example.com', 'agent'],
        ['alex.agent@example.com', 'agent'],
    ];

    foreach ($accounts as $index => [$email, $role]) {
        $form = html($this->get('/sign-in'))->filter('.demo-accounts form')->eq($index);
        $fields = [];

        foreach ($form->filter('input') as $input) {
            $fields[$input->getAttribute('name')] = $input->getAttribute('value');
        }

        expect($form->attr('method'))->toBe('POST')
            ->and($form->attr('action'))->toBe(route('login.store'))
            ->and(array_keys($fields))->toBe(['_token', 'email', 'password'])
            ->and($fields['email'])->toBe($email);

        $this->post((string) $form->attr('action'), $fields)->assertRedirect('/requests');

        expect(auth()->user()?->email)->toBe($email)
            ->and(auth()->user()?->role->value)->toBe($role);

        // Signing in issues a new CSRF token, so Sign Out uses the one on the page it lands on.
        $signOut = html($this->get('/requests'))->filter('form[action="'.route('logout').'"] input[name="_token"]');

        $this->post('/sign-out', ['_token' => $signOut->attr('value')])->assertRedirect('/sign-in');
        $this->assertGuest();
    }
})->group('f1');
