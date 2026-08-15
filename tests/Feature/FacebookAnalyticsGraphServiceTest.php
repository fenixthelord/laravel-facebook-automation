<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\Exceptions\FacebookAnalyticsGraphException;
use Fenixthelord\FacebookAutomation\Services\FacebookAnalyticsGraphService;
use Fenixthelord\FacebookAutomation\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class FacebookAnalyticsGraphServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_graph_version_config_changes_endpoint(): void
    {
        config()->set('facebook-automation.graph.version', 'v99.0');
        Http::fake(['*' => Http::response(['id' => '123', 'name' => 'Demo'], 200)]);

        $service = new FacebookAnalyticsGraphService();
        $service->getPageInfo('123', 'token-value');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/v99.0/123'));
    }

    public function test_page_info_reads_direct_graph_object(): void
    {
        Http::fake(['*' => Http::response([
            'id' => '123',
            'name' => 'Demo Page',
            'category' => 'Retail',
            'followers_count' => 77,
        ], 200)]);

        $info = (new FacebookAnalyticsGraphService())->getPageInfo('123', 'token-value');

        $this->assertSame('123', $info['id']);
        $this->assertSame(77, $info['followers_count']);
    }

    public function test_unsupported_page_metric_does_not_zero_other_metrics(): void
    {
        config()->set('facebook-automation.analytics.sync.page_metrics', ['bad_metric', 'page_media_view']);

        Http::fake(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            if (($query['metric'] ?? null) === 'bad_metric') {
                return Http::response([
                    'error' => ['message' => 'Unsupported metric', 'code' => 100],
                ], 400);
            }

            return Http::response([
                'data' => [[
                    'name' => 'page_media_view',
                    'period' => 'day',
                    'values' => [['value' => 15, 'end_time' => '2026-08-15T00:00:00+0000']],
                ]],
            ], 200);
        });

        $data = (new FacebookAnalyticsGraphService())->getPageInsights('123', 'token-value');

        $this->assertCount(1, $data);
        $this->assertSame('page_media_view', $data[0]['name']);
        Http::assertSentCount(2);
    }

    public function test_auth_failure_is_not_silently_returned_as_empty_data(): void
    {
        config()->set('facebook-automation.analytics.sync.page_metrics', ['page_media_view']);
        Http::fake(['*' => Http::response([
            'error' => ['message' => 'Invalid OAuth access token.', 'code' => 190],
        ], 401)]);

        try {
            (new FacebookAnalyticsGraphService())->getPageInsights('123', 'secret-token');
            $this->fail('Expected graph exception was not thrown.');
        } catch (FacebookAnalyticsGraphException $exception) {
            $this->assertSame(401, $exception->httpStatus);
            $this->assertSame(190, $exception->graphCode);
            $this->assertStringNotContainsString('secret-token', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_pagination_respects_requested_record_limit(): void
    {
        $next = 'https://graph.facebook.com/v25.0/next?after=abc&access_token=secret-token';
        Http::fakeSequence()
            ->push([
                'data' => [['id' => '1'], ['id' => '2']],
                'paging' => ['next' => $next],
            ], 200)
            ->push([
                'data' => [['id' => '3'], ['id' => '4']],
            ], 200);

        $posts = (new FacebookAnalyticsGraphService())->getPagePosts('123', 'secret-token', 3);

        $this->assertSame(['1', '2', '3'], array_column($posts, 'id'));
        Http::assertSentCount(2);
    }

    public function test_unsafe_pagination_url_is_rejected(): void
    {
        Http::fake(['*' => Http::response([
            'data' => [['id' => '1']],
            'paging' => ['next' => 'https://example.com/steal?access_token=secret-token'],
        ], 200)]);

        $this->expectException(FacebookAnalyticsGraphException::class);
        $this->expectExceptionMessage('unsafe pagination URL');

        (new FacebookAnalyticsGraphService())->getPagePosts('123', 'secret-token', 10);
    }

    public function test_unsupported_post_metrics_fall_back_to_post_list_without_insights(): void
    {
        config()->set('facebook-automation.analytics.sync.post_metrics', ['bad_post_metric']);
        $calls = 0;

        Http::fake(function (Request $request) use (&$calls) {
            $calls++;

            if ($calls === 1) {
                $this->assertStringContainsString('insights.metric', urldecode($request->url()));

                return Http::response([
                    'error' => ['message' => 'Unsupported metric', 'code' => 100],
                ], 400);
            }

            $this->assertStringNotContainsString('insights.metric', urldecode($request->url()));

            return Http::response(['data' => [['id' => 'post-1']]], 200);
        });

        $posts = (new FacebookAnalyticsGraphService())->getPagePosts('123', 'token-value', 10);

        $this->assertSame(['post-1'], array_column($posts, 'id'));
        Http::assertSentCount(2);
    }

    public function test_malformed_success_json_is_a_failure(): void
    {
        Http::fake(['*' => Http::response('not-json', 200, ['Content-Type' => 'application/json'])]);

        $this->expectException(FacebookAnalyticsGraphException::class);
        $this->expectExceptionMessage('malformed JSON');

        (new FacebookAnalyticsGraphService())->getPageInfo('123', 'token-value');
    }
}
