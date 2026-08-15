<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Jobs;

use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Fenixthelord\FacebookAutomation\Services\FacebookPublisher;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PostFacebookLinkCommentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 90;

    public array $backoff = [30, 120, 300];

    public int $uniqueFor = 600;

    public function __construct(public readonly int $facebookPostId)
    {
        $connection = config('facebook-automation.queue.connection');

        if (filled($connection)) {
            $this->onConnection($connection);
        }

        $this->onQueue((string) config('facebook-automation.queue.name', 'facebook'));
    }

    public function uniqueId(): string
    {
        return (string) $this->facebookPostId;
    }

    public function handle(FacebookPublisher $publisher): void
    {
        $post = FacebookPost::query()->find($this->facebookPostId);

        if ($post === null || blank($post->facebook_post_id) || filled($post->facebook_link_comment_id)) {
            return;
        }

        try {
            $result = $publisher->publishLinkComment($post);

            if (($result['skipped'] ?? false) === true) {
                $post->update(['link_comment_error' => null]);

                return;
            }

            $post->update([
                'link_comment_message' => (string) ($result['message'] ?? $post->link_comment_message),
                'facebook_link_comment_id' => (string) $result['id'],
                'link_comment_meta' => SecretRedactor::value($result),
                'link_comment_posted_at' => now(),
                'link_comment_error' => null,
            ]);
        } catch (Throwable $exception) {
            $post->update(['link_comment_error' => SecretRedactor::exception($exception)]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        FacebookPost::query()->whereKey($this->facebookPostId)->update([
            'link_comment_error' => SecretRedactor::exception($exception),
        ]);
    }
}
