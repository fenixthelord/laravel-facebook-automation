<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Data\ProductData;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FacebookContentGenerator
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly FacebookContentPolicy $policy,
    ) {}

    public function generate(ProductData $product): array
    {
        $useAi = $this->settings->bool('features.ai_generation', true);
        $apiKey = trim((string) config('facebook-automation.openai.api_key'));

        if (! $useAi || $apiKey === '') {
            return $this->fallback($product, $apiKey === '' ? 'OPENAI_API_KEY is missing.' : null);
        }

        try {
            return $this->generateWithOpenAi($product);
        } catch (Throwable $exception) {
            Log::warning('FACEBOOK_AUTOMATION_OPENAI_GENERATION_FAILED', [
                'exception' => get_class($exception),
                'error' => SecretRedactor::exception($exception),
            ]);

            if (! $this->settings->bool('features.template_fallback', true)) {
                throw $exception;
            }

            return $this->fallback($product, SecretRedactor::exception($exception));
        }
    }

    private function generateWithOpenAi(ProductData $product): array
    {
        $model = (string) config('facebook-automation.openai.model', 'gpt-5-mini');
        $baseUrl = rtrim((string) config('facebook-automation.openai.base_url', 'https://api.openai.com/v1'), '/');
        $timeout = max(10, (int) config('facebook-automation.openai.timeout', 60));
        $stylePrompt = trim((string) $this->settings->get(
            'content.style_prompt',
            config('facebook-automation.content.style_prompt'),
        ));

        $systemPrompt = <<<PROMPT
You write Facebook product posts for a retail store. Return Arabic JSON content only.

Mandatory public-post rules:
- Never include the current price, old price, discount percentage, currency, or any monetary value.
- Never include the product URL or any external URL.
- Never write that specifications are missing.
- Use only confirmed product data. You may infer the product's obvious general purpose from its name and category, but never invent material, measurements, quantity, power, origin, warranty, or accessories.
- End by asking the visitor to write any comment to receive the price and details privately. Do not require a specific word.

Mandatory private-message rules:
- Include product name, confirmed price, SKU when available, useful specifications/benefits, and product URL when available.
- If detailed specifications are absent, describe the obvious general use in safe marketing language without inventing technical facts.

The public reply must contain the literal placeholder {name}.
Keywords must be exactly ["*"].

Store style:
{$stylePrompt}
PROMPT;

        $response = Http::withToken((string) config('facebook-automation.openai.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout($timeout)
            ->retry(2, 1000, throw: false)
            ->post("{$baseUrl}/responses", [
                'model' => $model,
                'input' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    [
                        'role' => 'user',
                        'content' => json_encode(
                            $product->snapshot(),
                            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT,
                        ),
                    ],
                ],
                'store' => false,
                'max_output_tokens' => (int) config('facebook-automation.openai.max_output_tokens', 1600),
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => 'facebook_automation_product_post',
                        'strict' => true,
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'caption' => ['type' => 'string'],
                                'public_reply' => ['type' => 'string'],
                                'private_reply' => ['type' => 'string'],
                                'keywords' => [
                                    'type' => 'array',
                                    'items' => ['type' => 'string'],
                                ],
                            ],
                            'required' => ['caption', 'public_reply', 'private_reply', 'keywords'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        $payload = $response->json() ?? [];
        $outputText = $this->extractOutputText($payload);

        if ($outputText === '') {
            throw new RuntimeException('OpenAI returned no output text.');
        }

        $content = json_decode($outputText, true, 512, JSON_THROW_ON_ERROR);
        $normalized = $this->policy->normalize(
            (string) ($content['caption'] ?? ''),
            (string) ($content['private_reply'] ?? ''),
            (string) ($content['public_reply'] ?? ''),
            $product,
        );

        return [
            ...$normalized,
            'link_comment_message' => $this->policy->linkComment($product),
            'snapshot' => $product->snapshot(),
            'provider' => 'openai',
            'model' => $model,
            'response_id' => (string) ($payload['id'] ?? ''),
            'meta' => SecretRedactor::value([
                'usage' => $payload['usage'] ?? null,
                'status' => $payload['status'] ?? null,
            ]),
        ];
    }

    private function fallback(ProductData $product, ?string $generationError = null): array
    {
        $description = $this->policy->usableDescription($product);
        $marketingDetails = $description !== ''
            ? Str::limit($description, 700)
            : $this->policy->marketingDetails($product);

        $availability = $product->stockLabel
            ?? ($product->quantity !== null && $product->quantity <= 0 ? 'غير متوفر حالياً' : 'متوفر حالياً');

        $caption = implode("\n", array_filter([
            'بدك خيار عملي ومفيد للاستخدام اليومي؟',
            '',
            $product->name,
            '',
            $marketingDetails,
            '',
            $product->sku ? "رمز المنتج: {$product->sku}" : null,
            $product->condition ? "الحالة: {$product->condition}" : null,
            $availability,
            '',
            'اكتب أي تعليق ليوصلك السعر والتفاصيل عالخاص.',
        ], static fn (mixed $line): bool => $line !== null));

        $privateReply = implode("\n", array_filter([
            'أهلاً وسهلاً',
            '',
            "المنتج: {$product->name}",
            $product->sku ? "رمز المنتج: {$product->sku}" : null,
            $this->policy->priceLine($product),
            $product->condition ? "الحالة: {$product->condition}" : null,
            $product->stockLabel ? "التوفر: {$product->stockLabel}" : null,
            '',
            "مواصفات ومزايا:\n{$marketingDetails}",
            '',
            $product->productUrl ? "رابط المنتج: {$product->productUrl}" : null,
        ], static fn (mixed $line): bool => $line !== null));

        $normalized = $this->policy->normalize(
            $caption,
            $privateReply,
            (string) $this->settings->get(
                'content.public_reply_template',
                config('facebook-automation.content.public_reply_template'),
            ),
            $product,
        );

        return [
            ...$normalized,
            'link_comment_message' => $this->policy->linkComment($product),
            'snapshot' => $product->snapshot(),
            'provider' => 'template',
            'model' => null,
            'response_id' => null,
            'meta' => ['generation_error' => $generationError === null ? null : SecretRedactor::redact($generationError)],
        ];
    }

    private function extractOutputText(array $payload): string
    {
        $direct = trim((string) ($payload['output_text'] ?? ''));

        if ($direct !== '') {
            return $direct;
        }

        foreach ((array) ($payload['output'] ?? []) as $output) {
            foreach ((array) ($output['content'] ?? []) as $content) {
                $text = trim((string) ($content['text'] ?? ''));

                if ($text !== '') {
                    return $text;
                }
            }
        }

        return '';
    }
}
