<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Expired API tokens are deleted once a day, a day after they expire (SD-06).
Schedule::command('sanctum:prune-expired --hours=24')->daily();
