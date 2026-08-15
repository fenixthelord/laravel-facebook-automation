<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Data\MediaAsset;
use Fenixthelord\FacebookAutomation\Data\ProductData;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class FacebookPublisher
{
    public function __construct(
        private readonly FacebookGraphClient $graph,
        private readonly FacebookContentPolicy $policy,
        private readonly SettingsRepository $settings,
    ) {}

    public function publish(FacebookPost $post): array
    {
        if ($post->facebook_post_id) {
            return [
                'facebook_post_id' => $post->facebook_post_id,
                'permalink_url' => $post->facebook_permalink_url,
                'reused' => true,
            ];
        }

        $product = ProductData::fromSnapshot((array) $post->product_snapshot);
        $normalized = $this->policy->normalize(
            (string) $post->caption,
            (string) $post->private_reply_message,
            (string) $post->public_reply_message,
            $product,
        );

        $post->forceFill([
            'caption' => $normalized['caption'],
            'private_reply_message' => $normalized['private_reply'],
            'public_reply_message' => $normalized['public_reply'],
            'keywords' => ['*'],
        ])->save();

        $photoIds = $this->uploadUnpublishedPhotos($post, $product);

        if ($product->images !== [] && $photoIds === [] && ! config('facebook-automation.features.allow_text_only_when_images_fail', false)) {
            throw new RuntimeException('Facebook could not upload any image for this product post.');
        }

        $payload = $photoIds !== []
            ? $this->publishFeedWithPhotos($normalized['caption'], $photoIds)
            : $this->publishTextFeed($normalized['caption']);

        $postId = trim((string) ($payload['id'] ?? ''));

        if ($postId === '') {
            throw new RuntimeException('Facebook did not return a post ID.');
        }

        $details = $this->fetchPostDetails($postId);

        return [
            'facebook_post_id' => $postId,
            'permalink_url' => (string) ($details['permalink_url'] ?? ''),
            'response' => SecretRedactor::value($payload),
            'details' => SecretRedactor::value($details),
            'photo_ids' => $photoIds,
            'reused' => false,
        ];
    }

    public function publishLinkComment(FacebookPost $post): array
    {
        if (! $this->settings->bool('features.link_comment', true)) {
            return ['skipped' => true, 'reason' => 'feature_disabled'];
        }

        if ($post->facebook_link_comment_id) {
            return [
                'id' => $post->facebook_link_comment_id,
                'message' => $post->link_comment_message,
                'reused' => true,
            ];
        }

        $facebookPostId = trim((string) $post->facebook_post_id);

        if ($facebookPostId === '') {
            throw new RuntimeException('The Facebook post ID is missing.');
        }

        $product = ProductData::fromSnapshot((array) $post->product_snapshot);
        $message = trim((string) $post->link_comment_message);
        $message = $message !== '' ? $message : $this->policy->linkComment($product);

        if ($message === '') {
            return ['skipped' => true, 'reason' => 'missing_product_url'];
        }

        $existing = $this->findExistingPageComment($facebookPostId, $message);

        if ($existing) {
            return [
                'id' => (string) $existing['id'],
                'message' => $message,
                'reused' => true,
                'response' => SecretRedactor::value($existing),
            ];
        }

        $response = $this->graph->postForm("{$facebookPostId}/comments", ['message' => $message]);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        $id = trim((string) $response->json('id'));

        if ($id === '') {
            throw new RuntimeException('Facebook did not return a link comment ID.');
        }

        return [
            'id' => $id,
            'message' => $message,
            'reused' => false,
            'response' => SecretRedactor::value($response->json() ?? []),
        ];
    }

    /** @return array<int, string> */
    private function uploadUnpublishedPhotos(FacebookPost $post, ProductData $product): array
    {
        $maxImages = min(10, max(1, $this->settings->int('content.max_images', 4)));
        $images = collect($product->images)->take($maxImages);
        $photoIds = [];

        foreach ($images as $image) {
            try {
                $response = $this->uploadSingleImage($image);

                if ($response->failed()) {
                    throw new RequestException($response);
                }

                $photoId = trim((string) $response->json('id'));

                if ($photoId !== '') {
                    $photoIds[] = $photoId;
                }
            } catch (Throwable $exception) {
                $response = $exception instanceof RequestException ? $exception->response : null;

                Log::warning('FACEBOOK_AUTOMATION_IMAGE_UPLOAD_FAILED', [
                    'facebook_automation_post_id' => $post->id,
                    'subject_type' => $post->subject_type,
                    'subject_id' => $post->subject_id,
                    'image' => SecretRedactor::value($image->toArray()),
                    'http_status' => $response?->status(),
                    'facebook_error' => SecretRedactor::value($response?->json()),
                    'error' => SecretRedactor::exception($exception),
                ]);
            }
        }

        return $photoIds;
    }

    private function uploadSingleImage(MediaAsset $image)
    {
        if ($image->path && Storage::disk($image->disk)->exists($image->path)) {
            $stream = Storage::disk($image->disk)->readStream($image->path);

            if (is_resource($stream)) {
                try {
                    $mime = $image->mimeType
                        ?: Storage::disk($image->disk)->mimeType($image->path)
                        ?: 'application/octet-stream';

                    return $this->graph->request()
                        ->attach('source', $stream, basename($image->path), ['Content-Type' => $mime])
                        ->post($this->graph->url($this->graph->pageId().'/photos'), [
                            'published' => 'false',
                            'access_token' => $this->graph->pageAccessToken(),
                        ]);
                } finally {
                    fclose($stream);
                }
            }
        }

        if ($image->url && filter_var($image->url, FILTER_VALIDATE_URL)) {
            return $this->graph->postForm($this->graph->pageId().'/photos', [
                'url' => $image->url,
                'published' => 'false',
            ]);
        }

        throw new RuntimeException('The product image has no usable local file or public URL.');
    }

    private function publishFeedWithPhotos(string $message, array $photoIds): array
    {
        $payload = ['message' => $message];

        foreach ($photoIds as $index => $photoId) {
            $payload["attached_media[{$index}]"] = json_encode(['media_fbid' => $photoId], JSON_UNESCAPED_SLASHES);
        }

        $response = $this->graph->postForm($this->graph->pageId().'/feed', $payload);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json() ?? [];
    }

    private function publishTextFeed(string $message): array
    {
        $response = $this->graph->postForm($this->graph->pageId().'/feed', ['message' => $message]);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json() ?? [];
    }

    private function fetchPostDetails(string $postId): array
    {
        $response = $this->graph->get($postId, ['fields' => 'id,permalink_url,created_time']);

        return $response->successful() ? ($response->json() ?? []) : [];
    }

    private function findExistingPageComment(string $postId, string $message): ?array
    {
        $response = $this->graph->get("{$postId}/comments", [
            'fields' => 'id,message,from',
            'filter' => 'stream',
            'limit' => 100,
        ]);

        if ($response->failed()) {
            return null;
        }

        $expected = $this->normalizeComparisonText($message);

        foreach ((array) $response->json('data', []) as $comment) {
            if (
                trim((string) data_get($comment, 'from.id')) === $this->graph->pageId()
                && $this->normalizeComparisonText((string) ($comment['message'] ?? '')) === $expected
            ) {
                return $comment;
            }
        }

        return null;
    }

    private function normalizeComparisonText(string $text): string
    {
        return preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    }
}
