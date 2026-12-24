<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled housekeeping. In production the `scheduler` container runs
| `php artisan schedule:work`, which executes these at the given times.
*/

// Remove expired password reset tokens.
Schedule::command('auth:clear-resets')->everyFifteenMinutes();

// Remove mobile login tokens that expired over a day ago (D32). Expired tokens
// are refused anyway; this only keeps the table small.
Schedule::command('sanctum:prune-expired', ['--hours' => 24])->daily();

// Release the spots of card bookings stuck in `pending` for over 15 minutes
// (Exercise 5). Every minute, so spots are held at most ~16 minutes.
// withoutOverlapping(): if one run is slow, the next one is skipped instead of
// running alongside it (the row locks would keep that safe anyway).
Schedule::command('bookings:expire-pending')->everyMinute()->withoutOverlapping();

// Self-monitoring (D30): e-mails MONITOR_ALERT_EMAIL about a stuck queue,
// failed jobs, server errors or an old backup, and leaves the heartbeat that
// /up checks. withoutOverlapping(): a check stuck on a dead database must not
// pile up copies of itself.
Schedule::command('monitor:check')->everyFiveMinutes()->withoutOverlapping();

// Remove failed queue jobs older than a week.
Schedule::command('queue:prune-failed', ['--hours' => 24 * 7])->daily();
