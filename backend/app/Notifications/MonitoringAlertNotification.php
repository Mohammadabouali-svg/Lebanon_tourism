<?php

namespace App\Notifications;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/*
| Sent by monitor:check to MONITOR_ALERT_EMAIL (D30).
|
| Deliberately NOT ShouldQueue, unlike every other notification here: the
| queue may be exactly what is broken, and a queued alert about a dead queue
| worker would wait forever. monitor:check sends it with notifyNow().
*/
class MonitoringAlertNotification extends Notification
{
    /** @param  list<string>  $problems */
    public function __construct(
        public readonly array $problems,
    ) {}

    /** @return list<string> */
    public function via(AnonymousNotifiable $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(AnonymousNotifiable $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->error()
            ->subject('['.config('app.name').'] '.count($this->problems).' problem(s) need attention')
            ->line('monitor:check found the following on '.config('app.url').':');

        foreach ($this->problems as $problem) {
            $mail->line('- '.$problem);
        }

        return $mail->line('You will get a reminder every '.config('monitoring.remind_after_hours')
            .' hours while this lasts, and a message when it is resolved.');
    }
}
