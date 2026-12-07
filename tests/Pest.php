<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature tests boot the application on a fresh in-memory SQLite database.
| Never use DatabaseTruncation: Laravel truncates SQLite with DELETE FROM,
| which the append-only history triggers block.
|
| Unit and Arch tests run without the application, on Pest's own test case.
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
