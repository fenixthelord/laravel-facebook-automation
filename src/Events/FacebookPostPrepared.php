<?php

namespace Fenixthelord\FacebookAutomation\Events;

use Fenixthelord\FacebookAutomation\Models\FacebookPost;

final readonly class FacebookPostPrepared
{
    public function __construct(public FacebookPost $post)
    {
    }
}
