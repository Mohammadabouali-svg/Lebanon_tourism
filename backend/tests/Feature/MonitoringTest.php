<?php

namespace Tests\Feature;

use App\Notifications\MonitoringAlertNotification;
use App\Notifications\MonitoringRecoveredNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

/*
| monitor:check (docs/09 "Monitoring", D30): every 5 minutes it looks for
| problems and e-mails MONITOR_ALERT_EMAIL. An alert that cries wolf every
| 5 minutes gets ignored, and one that never fires is worse, so these tests
| pin down both when it alerts and when it stays quiet.
*/
class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private const OPS = 'ops@lebanon-tourism.test';

    private string $statusFile;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['monitoring.alert_email' => self::OPS]);

        $this->statusFile = tempnam(sys_get_temp_dir(), 'backup-status');
        unlink($this->statusFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->statusFile);

        parent::tearDown();
    }

    private function stuckJob(): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(30)->timestamp,
            'created_at' => now()->subMinutes(30)->timestamp,
        ]);
    }

    private function failedJob(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => fake()->uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RuntimeException: SMTP refused',
            'failed_at' => now()->subHour(),
        ]);
    }

    /** @return list<string> the alerts sent to ops, as one string each */
    private function alertsSent(): array
    {
        return Notification::sent(new AnonymousNotifiable, MonitoringAlertNotification::class)
            ->map(fn (MonitoringAlertNotification $n) => implode("\n", $n->problems))
            ->values()
            ->all();
    }

    public function test_a_healthy_system_sends_no_alert(): void
    {
        $this->artisan('monitor:check')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_a_job_waiting_too_long_in_the_queue_sends_an_alert_to_ops(): void
    {
        $this->stuckJob();

        $this->artisan('monitor:check')->assertFailed();

        Notification::assertSentOnDemand(
            MonitoringAlertNotification::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === self::OPS
                && str_contains(implode(' ', $n->problems), 'queue worker'),
        );
    }

    public function test_failed_jobs_of_the_last_day_are_reported(): void
    {
        $this->failedJob();

        $this->artisan('monitor:check')->assertFailed();

        $this->assertStringContainsString('1 failed queue job', $this->alertsSent()[0]);
    }

    public function test_the_same_problem_is_not_alerted_again_until_the_reminder_is_due(): void
    {
        $this->stuckJob();

        $this->artisan('monitor:check');
        $this->travel(5)->minutes();
        $this->artisan('monitor:check');
        $this->assertCount(1, $this->alertsSent());

        $this->travel(config('monitoring.remind_after_hours'))->hours();
        $this->artisan('monitor:check');
        $this->assertCount(2, $this->alertsSent());
    }

    public function test_a_new_kind_of_problem_is_alerted_at_once(): void
    {
        $this->stuckJob();
        $this->artisan('monitor:check');

        $this->failedJob();
        $this->travel(5)->minutes();
        $this->artisan('monitor:check');

        $alerts = $this->alertsSent();
        $this->assertCount(2, $alerts);
        $this->assertStringContainsString('failed queue job', $alerts[1]);
        $this->assertStringContainsString('queue worker', $alerts[1]);
    }

    public function test_an_all_clear_is_sent_when_the_problems_are_gone(): void
    {
        $this->stuckJob();
        $this->artisan('monitor:check');

        DB::table('jobs')->delete();
        $this->artisan('monitor:check')->assertSuccessful();
        $this->artisan('monitor:check')->assertSuccessful();

        Notification::assertSentOnDemandTimes(MonitoringRecoveredNotification::class, 1);
    }

    public function test_unexpected_server_errors_since_the_last_check_are_reported_once(): void
    {
        report(new RuntimeException('Something broke'));
        report(new RuntimeException('Something broke again'));

        $this->artisan('monitor:check')->assertFailed();
        $this->assertStringContainsString('2 server error(s)', $this->alertsSent()[0]);

        // Counted since the last check: the next check starts from zero.
        $this->artisan('monitor:check')->assertSuccessful();
    }

    public function test_client_errors_are_not_counted_as_server_errors(): void
    {
        $this->postJson('/api/login', [])->assertStatus(422);
        $this->getJson('/api/tours/999999')->assertNotFound();
        $this->getJson('/api/bookings')->assertUnauthorized();

        $this->artisan('monitor:check')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_a_missing_backup_status_is_reported(): void
    {
        config(['monitoring.backup_status_file' => $this->statusFile]);

        $this->artisan('monitor:check')->assertFailed();

        $this->assertStringContainsString('No successful backup', $this->alertsSent()[0]);
    }

    public function test_an_old_backup_is_reported_and_a_recent_one_is_not(): void
    {
        config(['monitoring.backup_status_file' => $this->statusFile]);

        file_put_contents($this->statusFile, now()->subHours(30)->utc()->format('Y-m-d\TH:i:s\Z')."\n");
        $this->artisan('monitor:check')->assertFailed();
        $this->assertStringContainsString('Last successful backup', $this->alertsSent()[0]);

        file_put_contents($this->statusFile, now()->subHours(2)->utc()->format('Y-m-d\TH:i:s\Z')."\n");
        $this->artisan('monitor:check')->assertSuccessful();
    }

    public function test_up_answers_500_when_the_scheduler_has_stopped_checking_in(): void
    {
        config(['app.debug' => false, 'monitoring.require_heartbeat' => true]);

        $this->getJson('/up')->assertStatus(500)->assertExactJson(['status' => 'down']);

        $this->artisan('monitor:check');
        $this->getJson('/up')->assertOk();

        $this->travel(config('monitoring.heartbeat_max_age_minutes') + 1)->minutes();
        $this->getJson('/up')->assertStatus(500);
    }

    public function test_up_ignores_the_heartbeat_where_no_scheduler_runs(): void
    {
        config(['app.debug' => false, 'monitoring.require_heartbeat' => false]);

        $this->getJson('/up')->assertOk()->assertExactJson(['status' => 'up']);
    }

    public function test_alerts_are_sent_directly_not_through_the_queue(): void
    {
        // The queue may be exactly what is broken: a queued alert about a
        // dead queue worker would never leave.
        $this->assertNotInstanceOf(ShouldQueue::class, new MonitoringAlertNotification([]));
        $this->assertNotInstanceOf(ShouldQueue::class, new MonitoringRecoveredNotification);
    }
}
