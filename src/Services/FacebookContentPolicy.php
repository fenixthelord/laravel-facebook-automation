<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Data\ProductData;
use Illuminate\Support\Str;

class FacebookContentPolicy
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function normalize(
        string $caption,
        string $privateReply,
        string $publicReply,
        ProductData $product,
    ): array {
        $caption = $this->sanitizePublicCaption($caption, $product);
        $privateReply = $this->ensurePrivateReply($privateReply, $product);
        $publicReply = $this->ensurePublicReply($publicReply);

        return [
            'caption' => $caption,
            'private_reply' => $privateReply,
            'public_reply' => $publicReply,
            'keywords' => ['*'],
        ];
    }

    public function sanitizePublicCaption(string $caption, ProductData $product): string
    {
        $caption = trim(strip_tags($caption));
        $lines = preg_split('/\R/u', $caption) ?: [];
        $forbiddenLinePatterns = [
            '/^\s*(?:السعر|سعر|price)\s*[:：-]?/iu',
            '/^\s*(?:بدلاً\s+من|بدل|old\s+price)\b/iu',
            '/^\s*(?:خصم|نسبة\s+الخصم|discount)\b/iu',
            '/^\s*(?:رابط\s+المنتج|الرابط|product\s+url)\s*[:：-]?/iu',
            '/https?:\/\/\S+/iu',
            '/لا\s+توجد\s+(?:أي\s+)?مواصفات/iu',
            '/لا\s+تتوفر\s+مواصفات/iu',
            '/no\s+additional\s+specifications/iu',
        ];

        $lines = array_values(array_filter($lines, function (string $line) use ($forbiddenLinePatterns): bool {
            foreach ($forbiddenLinePatterns as $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    return false;
                }
            }

            return true;
        }));

        $caption = trim(implode("\n", $lines));

        $caption = $this->removeProductMoneyValues($caption, $product);
        $caption = preg_replace('/https?:\/\/\S+/iu', '', $caption) ?? $caption;
        $caption = preg_replace('/(?:اكتب|علّق|علق)\s+(?:كلمة\s+)?(?:السعر|تفاصيل|بدي|مهتم)\b[^.\n]*/iu', '', $caption) ?? $caption;
        $caption = $this->cleanSpacing($caption);

        $cta = 'اكتب أي تعليق ليوصلك السعر والتفاصيل عالخاص.';

        if (Str::contains($caption, ['أي تعليق', 'اي تعليق']) === false) {
            $caption = trim($caption)."\n\n{$cta}";
        }

        return trim($caption);
    }

    public function usableDescription(ProductData $product): string
    {
        foreach ([$product->shortDescription, $product->description] as $description) {
            $description = trim((string) $description);

            if ($description !== '' && $this->containsMissingSpecsPlaceholder($description) === false) {
                return $description;
            }
        }

        return '';
    }

    public function marketingDetails(ProductData $product): string
    {
        $name = trim($product->name);
        $category = trim((string) $product->category);

        if ($category !== '') {
            return "{$name} خيار عملي ضمن فئة {$category}، مناسب للاستفادة اليومية من وظيفة المنتج الأساسية بطريقة مرتبة وسهلة.";
        }

        return "{$name} خيار عملي يساعدك تستفيد من وظيفة المنتج الأساسية بطريقة سهلة ومناسبة للاستخدام اليومي.";
    }

    public function priceLine(ProductData $product): string
    {
        if ($product->price === null) {
            return 'السعر: تواصل معنا لمعرفة السعر الحالي.';
        }

        $line = "السعر: {$product->price} {$product->currency}";

        if ($product->oldPrice !== null) {
            $line .= " بدلاً من {$product->oldPrice} {$product->currency}";
        }

        return $line;
    }

    public function linkComment(ProductData $product): string
    {
        if ($this->settings->bool('features.link_comment', true) === false || $product->productUrl === null) {
            return '';
        }

        $template = trim((string) $this->settings->get(
            'content.link_comment_template',
            config('facebook-automation.content.link_comment_template')
        ));

        if (str_contains($template, '{product_url}') === false) {
            $template .= "\n\n{product_url}";
        }

        return trim(strtr($template, [
            '{product_url}' => $product->productUrl,
            '{product_name}' => $product->name,
            '{sku}' => $product->sku ?? '',
        ]));
    }

    public function containsMissingSpecsPlaceholder(string $text): bool
    {
        return preg_match(
            '/لا\s+(?:توجد|تتوفر)\s+(?:أي\s+)?مواصفات|لا\s+يوجد\s+وصف|no\s+additional\s+specifications/iu',
            $text
        ) === 1;
    }

    private function removeProductMoneyValues(string $caption, ProductData $product): string
    {
        $currency = trim($product->currency);
        $currencyPattern = $currency !== ''
            ? preg_quote($currency, '/')
            : '(?:\$|€|£|USD|EUR|GBP|ل\.?س)';

        foreach (array_filter([$product->price, $product->oldPrice], static fn (mixed $value): bool => $value !== null && $value !== '') as $price) {
            $normalized = str_replace(',', '.', trim((string) $price));
            $variants = array_unique(array_filter([
                $normalized,
                rtrim(rtrim($normalized, '0'), '.'),
                number_format((float) $normalized, 2, '.', ''),
                number_format((float) $normalized, 0, '.', ''),
            ]));

            foreach ($variants as $variant) {
                $number = preg_quote($variant, '/');

                // Remove only price-shaped values next to a currency symbol/code so a
                // dimension such as 25×65 or a quantity in the title is preserved.
                $patterns = [
                    "/{$currencyPattern}\s*{$number}(?![\d.,])/iu",
                    "/(?<![\d.,]){$number}\s*{$currencyPattern}/iu",
                ];

                foreach ($patterns as $pattern) {
                    $caption = preg_replace($pattern, '', $caption) ?? $caption;
                }
            }
        }

        // Catch currency amounts that were generated in a different number format.
        return preg_replace(
            "/(?:{$currencyPattern}\s*[0-9]+(?:[.,][0-9]+)?|[0-9]+(?:[.,][0-9]+)?\s*{$currencyPattern})/iu",
            '',
            $caption,
        ) ?? $caption;
    }

    private function ensurePrivateReply(string $message, ProductData $product): string
    {
        $message = trim(strip_tags($message));
        $details = $this->usableDescription($product);
        $details = $details !== '' ? Str::limit($details, 700) : $this->marketingDetails($product);

        if ($message === '' || $this->containsMissingSpecsPlaceholder($message)) {
            $message = implode("\n", array_filter([
                'أهلاً وسهلاً',
                '',
                "المنتج: {$product->name}",
                $product->sku ? "رمز المنتج: {$product->sku}" : null,
                $this->priceLine($product),
                '',
                "مواصفات ومزايا:\n{$details}",
                '',
                $product->productUrl ? "رابط المنتج: {$product->productUrl}" : null,
            ], static fn (mixed $line): bool => $line !== null));
        }

        if (Str::contains($message, ['السعر:', 'السعر الحالي']) === false) {
            $message .= "\n\n".$this->priceLine($product);
        }

        if (Str::contains($message, ['مواصفات ومزايا', 'المواصفات والمزايا']) === false) {
            $message .= "\n\nمواصفات ومزايا:\n{$details}";
        }

        if ($product->productUrl && str_contains($message, $product->productUrl) === false) {
            $message .= "\n\nرابط المنتج: {$product->productUrl}";
        }

        return Str::limit(trim($message), 1900, '');
    }

    private function ensurePublicReply(string $message): string
    {
        $message = trim(strip_tags($message));

        if ($message === '') {
            $message = (string) $this->settings->get(
                'content.public_reply_template',
                config('facebook-automation.content.public_reply_template')
            );
        }

        if (str_contains($message, '{name}') === false) {
            $message = '{name} '.$message;
        }

        return Str::limit(trim($message), 950, '');
    }

    private function cleanSpacing(string $text): string
    {
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;

        return trim($text);
    }
}
