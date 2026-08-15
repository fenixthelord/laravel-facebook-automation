<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\FacebookAutomationPlugin;
use Fenixthelord\FacebookAutomation\Filament\Pages\AnalyticsDashboard;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Fenixthelord\FacebookAutomation\Tests\TestCase;
use Filament\Schemas\Schema;
use ReflectionClass;
use ReflectionMethod;

class SecurityAndCompatibilityTest extends TestCase
{
    public function test_secret_redactor_removes_known_and_inline_credentials(): void
    {
        config()->set('facebook-automation.graph.page_access_token', 'page-secret-token');
        config()->set('facebook-automation.graph.app_secret', 'app-secret-value');
        config()->set('facebook-automation.openai.api_key', 'sk-test-secret-key-123456789');
        config()->set('facebook-automation.analytics.alerts.notify_slack_webhook', 'https://hooks.slack.com/services/A/B/C');

        $message = 'GET https://graph.facebook.com/x?access_token=page-secret-token '
            .'app-secret-value sk-test-secret-key-123456789 https://hooks.slack.com/services/A/B/C';
        $redacted = SecretRedactor::redact($message);

        $this->assertStringNotContainsString('page-secret-token', $redacted);
        $this->assertStringNotContainsString('app-secret-value', $redacted);
        $this->assertStringNotContainsString('sk-test-secret-key-123456789', $redacted);
        $this->assertStringNotContainsString('hooks.slack.com/services/A/B/C', $redacted);
    }

    public function test_analytics_page_access_token_is_encrypted_at_rest(): void
    {
        $page = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::query()->create([
            'page_id' => 'encrypted-page',
            'name' => 'Encrypted Page',
            'access_token' => 'plain-page-token',
            'is_active' => true,
        ]);

        $raw = $page->getRawOriginal('access_token');

        $this->assertNotSame('plain-page-token', $raw);
        $this->assertSame('plain-page-token', $page->fresh()->access_token);
    }

    public function test_filament_plugin_and_resource_use_filament_five_shapes(): void
    {
        $plugin = new FacebookAutomationPlugin();
        $this->assertSame('laravel-facebook-automation', $plugin->getId());

        $dashboardReflection = new ReflectionClass(AnalyticsDashboard::class);
        $routePath = $dashboardReflection->getProperty('routePath');
        $this->assertSame('/facebook-analytics', $routePath->getValue());

        $form = new ReflectionMethod(FacebookAnalyticsPageResource::class, 'form');
        $type = $form->getParameters()[0]->getType();
        $this->assertSame(Schema::class, $type?->getName());
    }
}
