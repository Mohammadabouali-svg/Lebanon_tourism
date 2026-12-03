<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/*
| What "healthy" means for this app (docs/09 "Monitoring", D30). Used by
| `monitor:check` (every 5 minutes, e-mails ops) and by the /up health check
| (polled by an outside uptime monitor).
|
| The two halves cover each other's blind spot: monitor:check runs in the
| scheduler, so it cannot report that the scheduler died; /up is answered by
| the web container, so it reports exactly that, through the heartbeat
| monitor:check leaves behind.
|
| Shared data (heartbeat, server error count) lives in the default cache,
| the database: the web and scheduler containers do not share files.
*/
final class HealthMonitor
{
    private const HEARTBEAT_KEY = 'monitor:heartbeat';

    private const SERVER_ERRORS_KEY = 'monitor:server-errors';

    /**
     * Every current problem, keyed by kind. The key decides whether an
     * alert is new (monitor:check alerts when the set of keys changes); the
     * message may change from run to run (counts) without a new alert.
     *
     * Reading the server error count resets it: errors are counted "since
     * the last check". Call this from monitor:check only.
     *
     * @return array<string, string>
     */
    public function collectProblems(): array
    {
        try {
            DB::select('select 1');
        } catch (Throwable $e) {
            // Every other check needs the database.
            return ['database' => 'The database is unreachable: '.$e->getMessage()];
        }

        $problems = [];

        $stuckBefore = now()->subMinutes(config('monitoring.queue_stuck_minutes'))->timestamp;
        $stuck = DB::table('jobs')->whereNull('reserved_at')->where('available_at', '<=', $stuckBefore)->count();
        if ($stuck > 0) {
            $problems['queue_stuck'] = "{$stuck} queued job(s) waiting over ".config('monitoring.queue_stuck_minutes')
                .' minutes: is the queue worker running? (e-mails are not being sent)';
        }

        $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();
        if ($failed > 0) {
            $problems['failed_jobs'] = "{$failed} failed queue job(s) in the last 24 hours: see `php artisan queue:failed`.";
        }

        $errors = (int) Cache::pull(self::SERVER_ERRORS_KEY, 0);
        if ($errors > 0) {
            $problems['server_errors'] = "{$errors} server error(s) since the last check: see the php container's log.";
        }

        if ($backupProblem = $this->backupProblem()) {
            $problems['backup'] = $backupProblem;
        }

        return $problems;
    }

    private function backupProblem(): ?string
    {
        $file = config('monitoring.backup_status_file');
        if (! $file) {
            return null;
        }

        $content = is_readable($file) ? trim((string) file_get_contents($file)) : '';
        if ($content === '') {
            return "No successful backup recorded ({$file} is missing): is the backup container running?";
        }

        try {
            $last = CarbonImmutable::parse($content);
        } catch (Throwable) {
            return "Unreadable backup status in {$file}.";
        }

        $maxHours = config('monitoring.backup_max_age_hours');
        if ($last->lt(now()->subHours($maxHours))) {
            return "Last successful backup was {$last->diffForHumans()} ({$last->toIso8601String()}), more than {$maxHours} hours ago.";
        }

        return null;
    }

    public function recordHeartbeat(): void
    {
        Cache::forever(self::HEARTBEAT_KEY, now()->timestamp);
    }

    /**
     * Called from the exception handler for every reported (unexpected)
     * exception. Must never throw: it runs while an error is being handled,
     * possibly because the database (the cache) is down.
     */
    public function recordServerError(): void
    {
        try {
            Cache::add(self::SERVER_ERRORS_KEY, 0);
            Cache::increment(self::SERVER_ERRORS_KEY);
        } catch (Throwable) {
            // The log still has the error; monitor:check will report the
            // database itself if that is the cause.
        }
    }

    /**
     * For /up. Throws when the app cannot serve users: the database is
     * down, or (in production) the scheduler stopped running monitor:check.
     */
    public function assertLive(): void
    {
        DB::select('select 1');

        if (! config('monitoring.require_heartbeat')) {
            return;
        }

        $last = Cache::get(self::HEARTBEAT_KEY);
        $maxAge = config('monitoring.heartbeat_max_age_minutes');

        if ($last === null || $last < now()->subMinutes($maxAge)->timestamp) {
            throw new RuntimeException("monitor:check has not run for over {$maxAge} minutes: is the scheduler running?");
        }
    }
}
