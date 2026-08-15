<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Jobs;

use Fenixthelord\FacebookAutomation\Events\FacebookPostPublished;
use Fenixthelord\FacebookAutomation\Models\FacebookAutoReply;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Fenixthelord\FacebookAutomation\Services\FacebookPublisher;
use Fenixthelord\FacebookAutomation\Services\SettingsRepository;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PublishFacebookPostJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 180;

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

    public function handle(FacebookPublisher $publisher, SettingsRepository $settings): void
    {
        $post = FacebookPost::query()->find($this->facebookPostId);

        if (! $post) {
            return;
        }

        if ($post->facebook_post_id) {
            $this->ensureAutoReply($post, $settings);

            if (! $post->facebook_link_comment_id) {
                PostFacebookLinkCommentJob::dispatch($post->id);
            }

            return;
        }

        if (! $post->canBePublished()) {
            return;
        }

        $post->update([
            'status' => FacebookPost::STATUS_PUBLISHING,
            'publish_attempts' => $post->publish_attempts + 1,
            'error_message' => null,
        ]);

        try {
            $result = $publisher->publish($post);
            $post->update([
                'status' => FacebookPost::STATUS_PUBLISHED,
                'facebook_post_id' => (string) $result['facebook_post_id'],
                'facebook_permalink_url' => filled($result['permalink_url'] ?? null) ? (string) $result['permalink_url'] : null,
                'meta_response' => SecretRedactor::value($result),
                'published_at' => now(),
                'error_message' => null,
            ]);

            $post = $post->fresh();
            $this->ensureAutoReply($post, $settings);
            PostFacebookLinkCommentJob::dispatch($post->id);
            event(new FacebookPostPublished($post->fresh()));
        } catch (Throwable $exception) {
            $post->refresh();
            $post->update([
                'status' => $post->facebook_post_id ? FacebookPost::STATUS_PUBLISHED : FacebookPost::STATUS_FAILED,
                'error_message' => SecretRedactor::exception($exception),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        $post = FacebookPost::query()->find($this->facebookPostId);

        if ($post) {
            $post->update([
                'status' => $post->facebook_post_id ? FacebookPost::STATUS_PUBLISHED : FacebookPost::STATUS_FAILED,
                'error_message' => SecretRedactor::exception($exception),
            ]);
        }
    }

    private function ensureAutoReply(FacebookPost $post, SettingsRepository $settings): void
    {
        if (! $post->facebook_post_id || (! $settings->bool('features.private_replies', true) && ! $settings->bool('features.public_replies', true))) {
            return;
        }

        $autoReply = FacebookAutoReply::query()->firstOrNew(['post_id' => $post->facebook_post_id]);
        $autoReply->fill([
            'name' => 'Auto reply: '.$post->subjectLabel(),
            'post_id' => $post->facebook_post_id,
            'keywords' => ['*'],
            'private_message' => (string) $post->private_reply_message,
            'public_message' => (string) $post->public_reply_message,
            'is_active' => true,
            'priority' => 1000,
        ]);
        $autoReply->save();

        $post->update(['facebook_auto_reply_id' => $autoReply->id]);
    }
}
