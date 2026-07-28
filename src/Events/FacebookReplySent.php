<?php

namespace Fenixthelord\FacebookAutomation\Events;

use Fenixthelord\FacebookAutomation\Models\FacebookCommentReply;

final readonly class FacebookReplySent
{
    public function __construct(public FacebookCommentReply $reply)
    {
    }
}
