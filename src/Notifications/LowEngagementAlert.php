<?php

namespace Fenixthelord\FacebookAutomation\Notifications;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Filament\Notifications\Notification as FilamentNotification;

class LowEngagementAlert extends Notification
{
    use Queueable;

    public function __construct(
        protected FacebookAnalyticsPage $page,
        protected array $alerts
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $messages = collect($this->alerts)->pluck('message')->implode("\n");
        return FilamentNotification::make()
            ->title("⚠️ Alert: {$this->page->name}")
            ->body($messages)
            ->danger()
            ->actions([\Filament\Notifications\Actions\Action::make('view')->label('View Dashboard')->url('/admin/facebook-analytics')])
            ->getDatabaseMessage();
    }

    public function toMail(object $notifiable): \Illuminate\Notifications\Messages\MailMessage
    {
        $mail = (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject("Facebook Analytics Alert: {$this->page->name}")
            ->greeting("Hello!")
            ->line("We've detected performance issues on your Facebook page: **{$this->page->name}**");
        foreach ($this->alerts as $alert) $mail->line("- {$alert['message']}");
        return $mail->action('View Dashboard', url('/admin/facebook-analytics'))->line('Please review your content strategy.');
    }
}
