<?php

namespace App\Notifications;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/*
| The "all clear" after a MonitoringAlertNotification (D30). Not queued,
| for the same reason as the alert.
*/
class MonitoringRecoveredNotification extends Notification
{
    /** @return list<string> */
    public function via(AnonymousNotifiable $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(AnonymousNotifiable $notifiable): MailMessage
    {
        return (new MailMessage)
            ->success()
            ->subject('['.config('app.name').'] All problems resolved')
            ->line('monitor:check found no problems on '.config('app.url').' any more.');
    }
}
