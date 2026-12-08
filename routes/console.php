<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Expired API tokens are deleted once a day, a day after they expire (SD-06).
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Expired sessions are deleted once an hour, never during a request: the session
// lottery is off (config/session.php), so a request's own session save never
// loses its flashed message to a cleanup in the same request.
Schedule::command('session:garbage-collect')->hourly();
