<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Jobs;

use Fenixthelord\FacebookAutomation\Contracts\ProductProvider;
use Fenixthelord\FacebookAutomation\Data\ProductData;
use Fenixthelord\FacebookAutomation\Events\FacebookPostPrepared;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Fenixthelord\FacebookAutomation\Services\FacebookContentGenerator;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PrepareFacebookPostJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [10, 30, 90];

    public int $uniqueFor = 300;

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

    public function handle(FacebookContentGenerator $generator, ProductProvider $products): void
    {
        $post = FacebookPost::query()->find($this->facebookPostId);

        if (! $post || ! $post->canBeGenerated()) {
            return;
        }

        $product = $products->find($post->subject_id);

        if (! $product) {
            $snapshot = (array) $post->product_snapshot;

            if ($snapshot === []) {
                return;
            }

            $product = ProductData::fromSnapshot($snapshot);
        }

        $post->update([
            'status' => FacebookPost::STATUS_GENERATING,
            'error_message' => null,
        ]);

        try {
            $content = $generator->generate($product);
            $nextStatus = $post->auto_publish ? FacebookPost::STATUS_GENERATED : FacebookPost::STATUS_DRAFT;

            $post->update([
                'status' => $nextStatus,
                'caption' => $content['caption'],
                'link_comment_message' => $content['link_comment_message'],
                'public_reply_message' => $content['public_reply'],
                'private_reply_message' => $content['private_reply'],
                'keywords' => ['*'],
                'product_snapshot' => $content['snapshot'],
                'generation_provider' => $content['provider'],
                'generation_model' => $content['model'],
                'generation_response_id' => $content['response_id'],
                'generation_meta' => SecretRedactor::value($content['meta']),
                'generated_at' => now(),
                'error_message' => null,
            ]);

            event(new FacebookPostPrepared($post->fresh()));

            if ($post->auto_publish && ($post->scheduled_for === null || $post->scheduled_for->isPast())) {
                PublishFacebookPostJob::dispatch($post->id);
            }
        } catch (Throwable $exception) {
            $post->update([
                'status' => FacebookPost::STATUS_FAILED,
                'error_message' => SecretRedactor::exception($exception),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        FacebookPost::query()->whereKey($this->facebookPostId)->update([
            'status' => FacebookPost::STATUS_FAILED,
            'error_message' => SecretRedactor::exception($exception),
        ]);
    }
}
