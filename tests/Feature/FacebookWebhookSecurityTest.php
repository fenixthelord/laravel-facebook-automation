<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\Jobs\ProcessFacebookCommentJob;
use Fenixthelord\FacebookAutomation\Tests\TestCase;
use Illuminate\Support\Facades\Queue;

class FacebookWebhookSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('facebook-automation.graph.app_secret', 'webhook-secret');
        config()->set('facebook-automation.graph.verify_token', 'verify-me');
        config()->set('facebook-automation.features.validate_webhook_signature', true);
        Queue::fake();
    }

    public function test_valid_verification_challenge_uses_real_package_route(): void
    {
        $response = $this->get('/facebook-automation/webhook?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=12345');

        $response->assertOk();
        $this->assertSame('12345', $response->getContent());
    }

    public function test_invalid_verification_token_is_forbidden(): void
    {
        $this->get('/facebook-automation/webhook?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')
            ->assertForbidden();
    }

    public function test_valid_signature_dispatches_comment_once_even_when_webhook_is_duplicated(): void
    {
        $json = json_encode($this->commentPayload(), JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $json, 'webhook-secret');

        $this->postRaw($json, $signature)->assertOk();
        $this->postRaw($json, $signature)->assertOk();

        Queue::assertPushed(ProcessFacebookCommentJob::class, 1);
    }

    public function test_missing_or_invalid_signature_is_rejected(): void
    {
        $json = json_encode($this->commentPayload(), JSON_THROW_ON_ERROR);

        $this->postRaw($json, null)->assertForbidden();
        $this->postRaw($json, 'sha256='.str_repeat('0', 64))->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_malformed_json_is_rejected_after_valid_signature_check(): void
    {
        $json = '{';
        $signature = 'sha256='.hash_hmac('sha256', $json, 'webhook-secret');

        $this->postRaw($json, $signature)->assertBadRequest();
        Queue::assertNothingPushed();
    }

    private function postRaw(string $content, ?string $signature)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($signature !== null) {
            $server['HTTP_X_HUB_SIGNATURE_256'] = $signature;
        }

        return $this->call('POST', '/facebook-automation/webhook', [], [], [], $server, $content);
    }

    private function commentPayload(): array
    {
        return [
            'object' => 'page',
            'entry' => [[
                'id' => 'page-1',
                'changes' => [[
                    'field' => 'feed',
                    'value' => [
                        'item' => 'comment',
                        'verb' => 'add',
                        'comment_id' => 'comment-1',
                        'post_id' => 'post-1',
                        'message' => 'price?',
                        'from' => ['id' => 'person-1', 'name' => 'Person'],
                    ],
                ]],
            ]],
        ];
    }
}
