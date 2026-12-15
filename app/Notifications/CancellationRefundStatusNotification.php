<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CancellationRefundStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $reference,
        private string $subjectText,
        private string $messageText
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject($this->subjectText)
            ->greeting('Hello')
            ->line($this->messageText)
            ->line('Reference: '.$this->reference);
    }
}
