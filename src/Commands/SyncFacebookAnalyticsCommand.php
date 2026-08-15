<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Console\Command;
use Throwable;

class SyncFacebookAnalyticsCommand extends Command
{
    protected $signature = 'facebook-automation:analytics:sync {--page=}';

    protected $description = 'Sync Facebook analytics insights and posts.';

    public function handle(AnalyticsAggregator $aggregator): int
    {
        if (! config('facebook-automation.analytics.enabled', true)) {
            $this->info('Facebook analytics is disabled via config.');

            return self::SUCCESS;
        }

        $query = FacebookAnalyticsPage::query()->where('is_active', true);

        if ($pageId = $this->option('page')) {
            $query->where('page_id', $pageId);
        }

        $pages = $query->get();

        if ($pages->isEmpty()) {
            $this->warn('No active analytics pages found.');

            return self::FAILURE;
        }

        $failed = 0;

        foreach ($pages as $page) {
            $this->line("Syncing: {$page->name}");

            try {
                $aggregator->syncPage($page);
                $this->info("Synced: {$page->name}");
            } catch (Throwable $exception) {
                $failed++;
                $this->error("Failed: {$page->name} — ".SecretRedactor::exception($exception));
                report($exception);
            }
        }

        if ($failed > 0) {
            $this->error("Analytics sync completed with {$failed} failed page(s).");

            return self::FAILURE;
        }

        $this->info('Analytics sync completed successfully.');

        return self::SUCCESS;
    }
}
