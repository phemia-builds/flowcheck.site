<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

/**
 * Alerts for the people who run the platform: new visitors, pilot requests,
 * account activations and sign-ins. Always shown in the bell; emailed when
 * $email is true and PLATFORM_EMAIL_ALERTS is on.
 */
class PlatformAlert extends Notification
{
    use Queueable;

    /**
     * @param string $kind    visitor | pilot_request | activated | signed_in
     * @param array  $details label => value lines for the email
     */
    public function __construct(
        public string $kind,
        public string $message,
        public ?string $url = null,
        public bool $email = false,
        public ?string $subject = null,
        public array $details = [],
        public ?string $replyTo = null,
    ) {}

    public function via(object $notifiable): array
    {
        // Sent straight to an email address (no account): email or nothing.
        if ($notifiable instanceof AnonymousNotifiable) {
            return $this->email && config('services.platform.email_alerts') ? ['mail'] : [];
        }

        return $this->email && config('services.platform.email_alerts') ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject ?? $this->message)
            ->greeting($this->subject ?? 'Heads up')
            ->line($this->message);

        if ($this->replyTo) {
            $mail->replyTo($this->replyTo);
        }

        foreach (array_filter($this->details, fn ($v) => $v !== null && $v !== '') as $label => $value) {
            $mail->line("**{$label}:** {$value}");
        }

        if ($this->url) {
            $mail->action('Open in ' . config('app.name'), $this->url);
        }

        return $mail->salutation('— ' . config('app.name') . ' alerts');
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'message' => $this->message, 'url' => $this->url];
    }
}
