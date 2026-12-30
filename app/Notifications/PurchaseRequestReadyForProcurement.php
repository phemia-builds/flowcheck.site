<?php

namespace App\Notifications;

use App\Models\PurchaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PurchaseRequestReadyForProcurement extends Notification
{
    use Queueable;

    public function __construct(public PurchaseRequest $pr) {}

    public function via(object $notifiable): array
    {
        return \App\Support\Notifier::channels();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ready for procurement: {$this->pr->pr_number}")
            ->greeting("Hello {$notifiable->name},")
            ->line('A purchase request is fully approved and ready for procurement.')
            ->line("PR: **{$this->pr->pr_number}** — {$this->pr->title}")
            ->line('Amount: ZMW ' . number_format($this->pr->total_estimated_amount, 2))
            ->action('Open Request', route('app.purchase-requests.show', $this->pr));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message'  => "Purchase request {$this->pr->pr_number} is approved and ready for procurement.",
            'url'      => route('app.purchase-requests.show', $this->pr),
            'model'    => 'PurchaseRequest',
            'model_id' => $this->pr->id,
        ];
    }
}
