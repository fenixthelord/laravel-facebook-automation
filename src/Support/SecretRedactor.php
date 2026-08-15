<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Support;

use Throwable;

final class SecretRedactor
{
    public static function exception(Throwable $exception): string
    {
        return self::redact($exception->getMessage());
    }

    public static function redact(string $value): string
    {
        $secrets = [
            config('facebook-automation.graph.page_access_token'),
            config('facebook-automation.graph.app_secret'),
            config('facebook-automation.openai.api_key'),
            config('facebook-automation.analytics.alerts.notify_slack_webhook'),
        ];

        foreach ($secrets as $secret) {
            $secret = is_string($secret) ? trim($secret) : '';

            if ($secret !== '') {
                $value = str_replace($secret, '[REDACTED]', $value);
            }
        }

        $patterns = [
            '/([?&](?:access_token|app_secret|api_key|token)=)[^&\s]+/i' => '$1[REDACTED]',
            '/(Authorization:\s*Bearer\s+)[^\s]+/i' => '$1[REDACTED]',
            '/\bBearer\s+[A-Za-z0-9._~+\/-]{12,}\b/i' => 'Bearer [REDACTED]',
            '/\bsk-[A-Za-z0-9_-]{12,}\b/' => '[REDACTED_OPENAI_KEY]',
            '/https:\/\/hooks\.slack\.com\/services\/[^\s]+/i' => '[REDACTED_SLACK_WEBHOOK]',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $value = preg_replace($pattern, $replacement, $value) ?? $value;
        }

        return mb_substr($value, 0, 2000);
    }

    public static function value(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::redact($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $sanitized = [];

        foreach ($value as $key => $item) {
            $normalizedKey = strtolower((string) $key);

            if (preg_match('/(?:access[_-]?token|app[_-]?secret|api[_-]?key|authorization|password)/', $normalizedKey) === 1) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            $sanitized[$key] = self::value($item);
        }

        return $sanitized;
    }
}
