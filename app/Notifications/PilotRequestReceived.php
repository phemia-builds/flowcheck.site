<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Confirmation emailed to the person who asked to join the pilot. */
class PilotRequestReceived extends Notification
{
    public function __construct(
        public string $name,
        public string $company,
        public ?string $demo = null, // e.g. "Tuesday 22 December 2026 at 10:00 (Lusaka time)"
        public bool $wantsDemo = true,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $first = strtok($this->name, ' ') ?: $this->name;

        $mail = (new MailMessage)
            ->subject("You're on the {$app} pilot list")
            ->greeting("Hi {$first},")
            ->line("Thank you for asking to join the {$app} pilot programme for {$this->company}. We have your request.");

        if ($this->demo) {
            $mail->line("**Your preferred demo time:** {$this->demo}.")
                ->line('We will confirm this time with you, or suggest another if it is taken.');
        } elseif ($this->wantsDemo) {
            $mail->line('We will be in touch shortly to arrange a demo at a time that suits you.');
        } else {
            $mail->line('We will be in touch shortly about the next steps.');
        }

        return $mail
            ->line('**What happens next:** a short call to understand how your company buys today, then a guided demo using examples from your own purchases.')
            ->line('If you have any questions, simply reply to this email.')
            ->action("Visit {$app}", url('/'))
            ->salutation("Kind regards,\nThe {$app} team");
    }
}
