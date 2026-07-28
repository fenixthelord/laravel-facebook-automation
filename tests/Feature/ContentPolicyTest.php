<?php

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\Data\ProductData;
use Fenixthelord\FacebookAutomation\Services\FacebookContentPolicy;
use Fenixthelord\FacebookAutomation\Tests\TestCase;

class ContentPolicyTest extends TestCase
{
    public function test_it_removes_price_url_and_missing_specs_from_public_caption(): void
    {
        $product = new ProductData(
            subjectType: 'product',
            subjectId: '1',
            name: 'LIVARNO Stair Mats 25×65 cm - 15 pieces',
            sku: '4052916253779',
            description: 'لا توجد مواصفات إضافية مسجلة لهذا المنتج.',
            price: '22.00',
            oldPrice: '26.00',
            currency: '$',
            productUrl: 'https://example.test/products/1',
        );

        $policy = app(FacebookContentPolicy::class);
        $caption = $policy->sanitizePublicCaption(<<<'TXT'
LIVARNO Stair Mats

لا توجد مواصفات إضافية مسجلة لهذا المنتج.
السعر: 22 $ بدلاً من 26 $
خصم تقريبي: 15%
رابط المنتج: https://example.test/products/1
للطلب اكتب السعر في التعليقات.
TXT, $product);

        $this->assertStringNotContainsString('22', $caption);
        $this->assertStringNotContainsString('26', $caption);
        $this->assertStringNotContainsString('https://', $caption);
        $this->assertStringNotContainsString('لا توجد مواصفات', $caption);
        $this->assertStringContainsString('أي تعليق', $caption);
    }
}
