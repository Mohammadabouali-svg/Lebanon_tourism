<?php

namespace App\Console\Commands;

use App\Notifications\MonitoringAlertNotification;
use App\Notifications\MonitoringRecoveredNotification;
use App\Services\HealthMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/*
| Self-monitoring (docs/09 "Monitoring", D30). Scheduled every 5 minutes in
| routes/console.php; can also be run by hand:
|
|     docker compose exec php php artisan monitor:check
|
| What counts as a problem lives in HealthMonitor. This command decides
| when to tell someone, so the inbox stays worth reading:
|
|   - a new set of problems (a kind appeared or went away): alert now;
|   - the same problems as last time: remind after remind_after_hours;
|   - no problems after an alert: one "all clear".
|
| It also leaves the heartbeat that /up checks: if this command stops
| running, the outside uptime monitor sees /up fail.
|
| Exit code 1 while there are problems, so it is also usable from cron or CI.
*/
#[Signature('monitor:check')]
#[Description('Check queue, failed jobs, server errors and backups; e-mail ops when something is wrong')]
class MonitorCheck extends Command
{
    private const STATE_KEY = 'monitor:last-alert';

    public function handle(HealthMonitor $monitor): int
    {
        $problems = $monitor->collectProblems();

        if (! isset($problems['database'])) {
            $monitor->recordHeartbeat();
        }

        $state = Cache::store(config('monitoring.state_store'));
        /** @var array{kinds: list<string>, sent_at: int}|null $last */
        $last = $state->get(self::STATE_KEY);

        $kinds = array_keys($problems);
        sort($kinds);

        if ($problems === []) {
            if ($last !== null) {
                $this->send(new MonitoringRecoveredNotification);
                $state->forget(self::STATE_KEY);
            }
            $this->info('No problems.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        $reminderDue = $last !== null
            && $last['sent_at'] <= now()->subHours(config('monitoring.remind_after_hours'))->timestamp;

        if ($last === null || $last['kinds'] !== $kinds || $reminderDue) {
            $this->send(new MonitoringAlertNotification(array_values($problems)));
            $state->forever(self::STATE_KEY, ['kinds' => $kinds, 'sent_at' => now()->timestamp]);
        }

        return self::FAILURE;
    }

    private function send(MonitoringAlertNotification|MonitoringRecoveredNotification $notification): void
    {
        $to = config('monitoring.alert_email');

        if (! $to) {
            Log::warning('monitor:check has something to report but MONITOR_ALERT_EMAIL is empty.', [
                'problems' => $notification instanceof MonitoringAlertNotification ? $notification->problems : [],
            ]);

            return;
        }

        // notifyNow(): straight to the mailer, never through the queue
        // (see MonitoringAlertNotification).
        Notification::route('mail', $to)->notifyNow($notification);
    }
}
