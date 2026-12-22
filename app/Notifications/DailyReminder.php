<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyReminder extends Notification
{
    /** @param array<int, array{text: string, url: string}> $lines */
    public function __construct(private array $lines) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = count($this->lines);
        $mail  = (new MailMessage)
            ->subject($count === 1 ? 'OJT reminder: 1 item needs your attention' : "OJT reminder: {$count} items need your attention")
            ->greeting('Hello ' . ($notifiable->first_name ?: $notifiable->username ?: '') . ',')
            ->line('Here is what needs your attention today:');

        foreach ($this->lines as $line) {
            $mail->line('• ' . $line['text']);
        }

        return $mail
            ->action('Open IntelliOJT', url('/'))
            ->line('You can turn these emails off any time under Account > Email reminders.');
    }
}
