<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Http\Controllers;

use Fenixthelord\FacebookAutomation\Jobs\ProcessFacebookCommentJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use JsonException;

class FacebookWebhookController
{
    public function __invoke(Request $request): Response
    {
        if ($request->isMethod('get')) {
            return $this->verifyWebhook($request);
        }

        if (config('facebook-automation.features.validate_webhook_signature', true) && ! $this->isValidSignature($request)) {
            Log::warning('FACEBOOK_AUTOMATION_WEBHOOK_INVALID_SIGNATURE', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_FORBIDDEN);
        }

        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['message' => 'Malformed JSON payload.'], Response::HTTP_BAD_REQUEST);
        }

        if (! is_array($payload)) {
            return response()->json(['message' => 'Malformed JSON payload.'], Response::HTTP_BAD_REQUEST);
        }

        if (($payload['object'] ?? null) !== 'page') {
            return response()->json(['message' => 'Ignored non-page webhook.']);
        }

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $pageId = trim((string) ($entry['id'] ?? ''));

            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (! is_array($change) || ($change['field'] ?? null) !== 'feed') {
                    continue;
                }

                $value = is_array($change['value'] ?? null) ? $change['value'] : [];

                if (($value['item'] ?? null) === 'comment' && ($value['verb'] ?? null) === 'add') {
                    $this->dispatchCommentJob($pageId, $value);
                }
            }
        }

        return response()->json(['message' => 'EVENT_RECEIVED']);
    }

    private function verifyWebhook(Request $request): Response
    {
        $mode = $request->query('hub.mode') ?? $request->query('hub_mode');
        $token = $request->query('hub.verify_token') ?? $request->query('hub_verify_token');
        $challenge = $request->query('hub.challenge') ?? $request->query('hub_challenge');
        $verifyToken = trim((string) config('facebook-automation.graph.verify_token'));

        if ($verifyToken !== '' && $mode === 'subscribe' && hash_equals($verifyToken, (string) $token)) {
            return response((string) $challenge, Response::HTTP_OK);
        }

        return response('Forbidden', Response::HTTP_FORBIDDEN);
    }

    private function isValidSignature(Request $request): bool
    {
        $secret = trim((string) config('facebook-automation.graph.app_secret'));
        $signature = trim((string) $request->header('X-Hub-Signature-256'));

        if ($secret === '' || preg_match('/^sha256=[a-f0-9]{64}$/i', $signature) !== 1) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, strtolower($signature));
    }

    private function dispatchCommentJob(string $pageId, array $value): void
    {
        $commentId = trim((string) ($value['comment_id'] ?? ''));
        $postId = trim((string) ($value['post_id'] ?? ''));

        if ($commentId === '') {
            Log::warning('FACEBOOK_AUTOMATION_WEBHOOK_COMMENT_ID_MISSING', ['page_id' => $pageId]);

            return;
        }

        $idempotencyKey = 'fb_webhook:'.hash('sha256', "{$pageId}|{$postId}|{$commentId}");
        $ttl = max(60, (int) config('facebook-automation.webhook.idempotency_ttl_seconds', 86400));

        if (! Cache::add($idempotencyKey, true, now()->addSeconds($ttl))) {
            Log::info('FACEBOOK_AUTOMATION_WEBHOOK_DUPLICATE_SKIPPED', [
                'page_id' => $pageId,
                'comment_id' => $commentId,
            ]);

            return;
        }

        ProcessFacebookCommentJob::dispatch($pageId, $value);
    }
}
