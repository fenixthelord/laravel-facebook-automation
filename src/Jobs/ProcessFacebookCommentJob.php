<?php

namespace Fenixthelord\FacebookAutomation\Jobs;

use Fenixthelord\FacebookAutomation\Services\FacebookCommentProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessFacebookCommentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 90;

    public array $backoff = [30, 120, 300];

    public int $uniqueFor = 600;

    public function __construct(public readonly string $pageId, public readonly array $value)
    {
        $connection = config('facebook-automation.queue.connection');

        if (filled($connection)) {
            $this->onConnection($connection);
        }

        $this->onQueue((string) config('facebook-automation.queue.name', 'facebook'));
    }

    public function uniqueId(): string
    {
        return (string) ($this->value['comment_id'] ?? sha1(json_encode($this->value)));
    }

    public function handle(FacebookCommentProcessor $processor): void
    {
        $processor->process($this->pageId, $this->value);
    }
}
