<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FacebookReplyService
{
    public function __construct(private readonly FacebookGraphClient $graph)
    {
    }

    public function sendPrivateReply(string $commentId, string $message): array
    {
        if (mb_strlen($message, 'UTF-8') >= 2000) {
            throw new InvalidArgumentException('Facebook private reply must be shorter than 2000 characters.');
        }

        $response = $this->graph->postJson($this->graph->pageId() . '/messages', [
            'recipient' => ['comment_id' => $commentId],
            'message' => ['text' => Str::limit($message, 1900, '')],
        ]);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json() ?? [];
    }

    public function sendPublicReply(string $commentId, string $message): array
    {
        $response = $this->graph->postForm("{$commentId}/comments", [
            'message' => Str::limit($message, 950, ''),
        ]);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json() ?? [];
    }
}
