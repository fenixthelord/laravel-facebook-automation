<?php

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator;
use Illuminate\Console\Command;

class SyncFacebookAnalyticsCommand extends Command
{
    protected $signature = 'facebook-automation:analytics:sync {--page=}';
    protected $description = 'Sync Facebook analytics insights and posts';

    public function handle(AnalyticsAggregator $aggregator): int
    {
        $query = FacebookAnalyticsPage::where('is_active', true);
        if ($pageId = $this->option('page')) {
            $query->where('page_id', $pageId);
        }
        $pages = $query->get();
        if ($pages->isEmpty()) {
            $this->warn('No active analytics pages found.');
            return self::FAILURE;
        }
        $bar = $this->output->createProgressBar($pages->count());
        foreach ($pages as $page) {
            $this->info("Syncing: {$page->name}");
            $aggregator->syncPage($page);
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info('Analytics sync completed!');
        return self::SUCCESS;
    }
}
