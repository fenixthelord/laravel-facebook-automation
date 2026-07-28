<?php

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\Models\FacebookAutoReply;
use Fenixthelord\FacebookAutomation\Tests\TestCase;

class AutoReplyTest extends TestCase
{
    public function test_wildcard_matches_any_comment(): void
    {
        $reply = FacebookAutoReply::query()->create([
            'name' => 'Every comment',
            'post_id' => 'page_post',
            'keywords' => ['*'],
            'private_message' => 'Private details',
            'is_active' => true,
            'priority' => 100,
        ]);

        $matched = FacebookAutoReply::matchingForComment('page_post', 'مرحبا');

        $this->assertTrue($reply->is($matched));
    }
}
