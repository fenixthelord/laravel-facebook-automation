<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Events\FacebookReplySent;
use Fenixthelord\FacebookAutomation\Models\FacebookAutoReply;
use Fenixthelord\FacebookAutomation\Models\FacebookCommentReply;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Throwable;

class FacebookCommentProcessor
{
    public function __construct(
        private readonly FacebookReplyService $replyService,
        private readonly SettingsRepository $settings,
    ) {}

    public function process(string $pageId, array $value): void
    {
        if (! $this->settings->bool('enabled', true)) {
            return;
        }

        $commentId = trim((string) ($value['comment_id'] ?? ''));
        $postId = trim((string) ($value['post_id'] ?? ''));
        $fromId = trim((string) data_get($value, 'from.id', ''));
        $fromName = trim((string) data_get($value, 'from.name', ''));
        $senderId = trim((string) ($value['sender_id'] ?? $fromId));
        $commentMessage = trim((string) ($value['message'] ?? ''));
        $commenterName = $fromName !== '' ? $fromName : 'صديقنا';

        if ($commentId === '') {
            Log::warning('FACEBOOK_AUTOMATION_COMMENT_ID_MISSING');

            return;
        }

        if (($pageId !== '' && $fromId === $pageId) || ($pageId !== '' && $senderId === $pageId)) {
            Log::info('FACEBOOK_AUTOMATION_SELF_COMMENT_IGNORED', compact('commentId', 'postId'));

            return;
        }

        $reply = FacebookCommentReply::query()
            ->with('autoReply')
            ->where('comment_id', $commentId)
            ->first();

        if ($reply?->status === 'sent') {
            return;
        }

        $autoReply = $reply?->autoReply
            ?? FacebookAutoReply::matchingForComment($postId, $commentMessage);

        if (! $autoReply) {
            Log::info('FACEBOOK_AUTOMATION_NO_MATCHING_REPLY', compact('commentId', 'postId'));

            return;
        }

        $privateMessage = filled($reply?->private_reply_message)
            ? (string) $reply->private_reply_message
            : $this->prependGreeting(
                $this->render((string) $autoReply->private_message, $commenterName, $commentMessage, $postId, $commentId),
                $commenterName,
            );

        $publicTemplate = filled($autoReply->public_message)
            ? (string) $autoReply->public_message
            : '{name} تم إرسال السعر والتفاصيل عالخاص.';

        $publicMessage = filled($reply?->public_reply_message)
            ? (string) $reply->public_reply_message
            : $this->render($publicTemplate, $commenterName, $commentMessage, $postId, $commentId);

        $reply ??= FacebookCommentReply::query()->firstOrCreate(
            ['comment_id' => $commentId],
            [
                'facebook_auto_reply_id' => $autoReply->id,
                'page_id' => $pageId,
                'post_id' => $postId,
                'sender_id' => $senderId,
                'sender_name' => $commenterName,
                'comment_message' => $commentMessage,
                'private_reply_message' => $privateMessage,
                'public_reply_message' => $publicMessage,
                'status' => 'pending',
            ],
        );

        $responses = is_array($reply->meta_response) ? $reply->meta_response : [];
        $privateEnabled = $this->settings->bool('features.private_replies', true);
        $publicEnabled = $this->settings->bool('features.public_replies', true);

        if ($privateEnabled && $reply->private_sent_at === null) {
            try {
                $responses['private_reply'] = SecretRedactor::value(
                    $this->replyService->sendPrivateReply($commentId, $privateMessage),
                );
                $reply->update([
                    'status' => 'private_sent',
                    'meta_response' => $responses,
                    'private_sent_at' => now(),
                    'error_message' => null,
                ]);
            } catch (Throwable $exception) {
                $this->markFailed($reply, $exception, 'private_reply', $responses);

                throw $exception;
            }
        }

        if ($publicEnabled && $reply->public_sent_at === null) {
            try {
                $responses['public_reply'] = SecretRedactor::value(
                    $this->replyService->sendPublicReply($commentId, $publicMessage),
                );
                $reply->update([
                    'meta_response' => $responses,
                    'public_sent_at' => now(),
                    'error_message' => null,
                ]);
            } catch (Throwable $exception) {
                $this->markFailed(
                    $reply,
                    $exception,
                    'public_reply',
                    $responses,
                    partial: $reply->private_sent_at !== null,
                );

                throw $exception;
            }
        }

        $reply->refresh();
        $privateDone = ! $privateEnabled || $reply->private_sent_at !== null;
        $publicDone = ! $publicEnabled || $reply->public_sent_at !== null;

        if ($privateDone && $publicDone) {
            $reply->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);

            $autoReply->increment('sent_count');
            $autoReply->forceFill(['last_sent_at' => now()])->save();
            event(new FacebookReplySent($reply->fresh()));
        }
    }

    private function markFailed(
        FacebookCommentReply $reply,
        Throwable $exception,
        string $stage,
        array $responses,
        bool $partial = false,
    ): void
    {
        $response = $exception instanceof RequestException ? $exception->response : null;
        $responses['failed_stage'] = $stage;
        $responses['error_response'] = SecretRedactor::value($response?->json());
        $message = $response?->body() ?? $exception->getMessage();

        $reply->update([
            'status' => $partial ? 'partial' : 'failed',
            'meta_response' => SecretRedactor::value($responses),
            'error_message' => SecretRedactor::redact($message),
        ]);
    }

    private function render(string $template, string $name, string $comment, string $postId, string $commentId): string
    {
        return trim(strtr($template, [
            '{name}' => $name,
            '{comment}' => $comment,
            '{post_id}' => $postId,
            '{comment_id}' => $commentId,
        ]));
    }

    private function prependGreeting(string $message, string $name): string
    {
        $message = trim($message);
        $greeting = "أهلاً {$name}";

        return str_starts_with($message, $greeting) ? $message : "{$greeting}\n\n{$message}";
    }
}
