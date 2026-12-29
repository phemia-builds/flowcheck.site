<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirmation emailed to the person who filled in the pilot form.
 *
 * Anyone can type anyone's address into a public form, so nothing the
 * visitor wrote is repeated here except a plain first name.
 */
class PilotRequestReceived extends Notification
{
    use Queueable;

    public function __construct(public string $name, public bool $wantsDemo = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $first = preg_split('/\s+/u', trim($this->name))[0] ?? '';
        $greeting = preg_match("/^[\p{L}'’-]{1,40}$/u", $first) ? "Hello {$first}," : 'Hello,';
        $app = config('app.name');

        return (new MailMessage)
            ->subject("We've received your {$app} pilot request")
            ->greeting($greeting)
            ->line("Thank you for your interest in the {$app} pilot programme. Your request has reached us.")
            ->line($this->wantsDemo
                ? 'We will contact you to arrange your live demo and talk through how your purchasing works today.'
                : 'We will contact you to talk through how your purchasing works today.')
            ->line("If you did not fill in this form, you can ignore this email.")
            ->salutation("The {$app} team");
    }
}
