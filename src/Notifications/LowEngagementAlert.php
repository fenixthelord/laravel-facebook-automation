<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Notifications;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowEngagementAlert extends Notification
{
    use Queueable;

    public function __construct(
        protected FacebookAnalyticsPage $page,
        protected array $alerts
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Facebook Analytics Alert: {$this->page->name}")
            ->greeting('Hello!')
            ->line("We've detected performance issues on your Facebook page: **{$this->page->name}**");

        foreach ($this->alerts as $alert) {
            $mail->line("- {$alert['message']}");
        }

        return $mail
            ->line('Please review your content strategy.');
    }
}