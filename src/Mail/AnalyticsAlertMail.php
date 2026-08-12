<?php

namespace Fenixthelord\FacebookAutomation\Mail;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AnalyticsAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public FacebookAnalyticsPage $page,
        public array $alerts
    ) {}

    public function build(): self
    {
        return $this->subject("Facebook Analytics Alert: {$this->page->name}")
            ->view('facebook-automation::emails.alert')
            ->with(['page' => $this->page, 'alerts' => $this->alerts]);
    }
}
