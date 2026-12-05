<?php

namespace App\Notifications;

use App\Support\Notifier;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerts for the people who run the platform: new visitors, pilot requests,
 * account activations and sign-ins.
 */
class PlatformAlert extends Notification
{
    use Queueable;

    /**
     * @param string $kind  visitor | pilot_request | activated | signed_in
     * @param bool   $email also email it (when NOTIFY_BY_EMAIL is on)
     */
    public function __construct(
        public string $kind,
        public string $message,
        public ?string $url = null,
        public bool $email = false,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->email ? Notifier::channels() : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(config('app.name') . ': ' . $this->message)
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message);

        return $this->url ? $mail->action('Open', $this->url) : $mail;
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'message' => $this->message, 'url' => $this->url];
    }
}
