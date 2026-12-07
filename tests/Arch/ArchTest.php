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
