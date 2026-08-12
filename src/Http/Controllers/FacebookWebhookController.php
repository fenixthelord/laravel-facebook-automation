<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Http\Controllers;

use Fenixthelord\FacebookAutomation\Jobs\ProcessFacebookCommentJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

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

        $payload = $request->all();

        if (($payload['object'] ?? null) !== 'page') {
            return response()->json(['message' => 'Ignored non-page webhook.']);
        }

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            $pageId = trim((string) ($entry['id'] ?? ''));

            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? null) !== 'feed') {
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
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');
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

        if ($secret === '' || $signature === '' || ! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    private function dispatchCommentJob(string $pageId, array $value): void
    {
        $commentId = $value['comment_id'] ?? ($value['from']['id'] ?? '').'_'.($value['created_time'] ?? '');
        $postId = $value['post_id'] ?? '';
        $idempotencyKey = "fb_webhook:{$pageId}:{$postId}:{$commentId}";

        if (Cache::has($idempotencyKey)) {
            Log::info('Webhook duplicate skipped', [
                'page_id' => $pageId,
                'comment_id' => $commentId,
            ]);

            return;
        }

        Cache::put($idempotencyKey, true, now()->addMinutes(5));

        ProcessFacebookCommentJob::dispatch($pageId, $value);
    }
}