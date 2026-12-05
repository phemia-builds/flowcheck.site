<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Sends a notification without letting a mail/queue failure break the
 * user's request. In-app (database) notifications are always stored.
 */
class Notifier
{
    public static function send($notifiables, Notification $notification): void
    {
        if ($notifiables instanceof \Illuminate\Database\Eloquent\Model) {
            $notifiables = [$notifiables];
        }

        foreach (collect($notifiables)->filter() as $notifiable) {
            try {
                $notifiable->notify($notification);
            } catch (\Throwable $e) {
                Log::warning('Notification failed: '.$e->getMessage(), [
                    'notification' => get_class($notification),
                ]);
            }
        }
    }

    /** Channels for all app notifications: database always, mail when enabled. */
    public static function channels(): array
    {
        return config('services.notifications.mail', false) ? ['database', 'mail'] : ['database'];
    }
}
