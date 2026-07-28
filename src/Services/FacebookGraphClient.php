<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class FacebookGraphClient
{
    public function get(string $path, array $query = []): Response
    {
        return $this->request()->get($this->url($path), [
            ...$query,
            'access_token' => $query['access_token'] ?? $this->pageAccessToken(),
        ]);
    }

    public function postForm(string $path, array $data = []): Response
    {
        return $this->request()->asForm()->post($this->url($path), [
            ...$data,
            'access_token' => $data['access_token'] ?? $this->pageAccessToken(),
        ]);
    }

    public function postJson(string $path, array $data = []): Response
    {
        return $this->request()->asJson()->post($this->url($path), [
            ...$data,
            'access_token' => $data['access_token'] ?? $this->pageAccessToken(),
        ]);
    }

    public function request(): PendingRequest
    {
        return Http::acceptJson()->timeout(max(10, (int) config('facebook-automation.graph.timeout', 45)));
    }

    public function pageId(): string
    {
        $pageId = trim((string) config('facebook-automation.graph.page_id'));

        if ($pageId === '') {
            throw new InvalidArgumentException('FACEBOOK_PAGE_ID is missing.');
        }

        return $pageId;
    }

    public function pageAccessToken(): string
    {
        $token = trim((string) config('facebook-automation.graph.page_access_token'));

        if ($token === '') {
            throw new InvalidArgumentException('FACEBOOK_PAGE_ACCESS_TOKEN is missing.');
        }

        return $token;
    }

    public function url(string $path): string
    {
        $version = trim((string) config('facebook-automation.graph.version', 'v25.0'));

        return 'https://graph.facebook.com/' . $version . '/' . ltrim($path, '/');
    }
}
