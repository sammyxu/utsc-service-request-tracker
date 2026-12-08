<?php

declare(strict_types=1);

// T-172 | Must | M0 | RC.7, SD-16
// Pest's security preset bans md5, sha1, rand, uniqid, eval, exec, shell_exec,
// system, passthru, unserialize, extract and similar functions in the app's own
// namespaces (app/ and database/). Tests are not scanned.
arch('T-172 the code uses none of the functions in the security preset')
    ->preset()->security()
    ->group('f3');

arch('T-172 the code leaves no dd, dump, ray or var_dump calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed()
    ->group('f3');

// T-173 | Should | M1 | R1.5, R5.5, R7.10, RG.8
// The layer rules in 02 Project Plan, Architecture (Must-nots). The route audit is
// in tests/Feature/Platform/RouteAuditTest.php, and the scans for request lookups
// and env() are in tests/Arch/SourceScanTest.php.
arch('T-173 controllers do not use the database directly')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\DatabaseManager', 'Illuminate\Database\Connection'])
    ->group('f1', 'f5', 'f7');

arch('T-173 the lifecycle touches neither HTTP nor the database')
    ->expect('App\Lifecycle')
    ->not->toUse([
        'Illuminate\Http', 'Illuminate\Routing', 'Illuminate\Session', 'Illuminate\Support\Facades',
        'Illuminate\Database\Query', 'Illuminate\Database\Eloquent\Builder', 'Illuminate\Database\DatabaseManager',
        'Illuminate\Database\Connection', 'request', 'response', 'redirect', 'session', 'auth',
    ])
    ->group('f1', 'f5', 'f7');

arch('T-173 actions are final')
    ->expect('App\Actions')
    ->toBeFinal()
    ->group('f1', 'f5', 'f7');

arch('T-173 actions have one public method, handle()')
    ->expect('App\Actions')
    ->toHaveMethod('handle')
    ->not->toHavePublicMethodsBesides(['handle'])
    ->group('f1', 'f5', 'f7');

arch('T-173 actions never read the request, the session or the signed-in user')
    ->expect('App\Actions')
    ->not->toUse([
        'Illuminate\Http\Request', 'Illuminate\Support\Facades\Request', 'Illuminate\Support\Facades\Auth',
        'Illuminate\Support\Facades\Session', 'Illuminate\Contracts\Auth\Guard', 'Illuminate\Contracts\Auth\Factory',
        'request', 'session', 'auth',
    ])
    ->group('f1', 'f5', 'f7');
