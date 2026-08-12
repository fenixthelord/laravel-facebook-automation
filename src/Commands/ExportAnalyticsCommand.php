<?php

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsExportService;
use Illuminate\Console\Command;

class ExportAnalyticsCommand extends Command
{
    protected $signature = 'facebook-automation:analytics:export {--page=} {--days=30} {--format=pdf}';
    protected $description = 'Export Facebook analytics report (pdf, excel, posts-excel)';

    public function handle(AnalyticsExportService $service): int
    {
        $pageId = $this->option('page');
        $days = (int) $this->option('days');
        $format = $this->option('format');
        if (!$pageId) {
            $this->error('Please provide --page option');
            return self::FAILURE;
        }
        $page = FacebookAnalyticsPage::where('page_id', $pageId)->first();
        if (!$page) {
            $this->error("Page {$pageId} not found");
            return self::FAILURE;
        }
        $this->info("Exporting {$format} for {$page->name}...");
        $url = match ($format) {
            'pdf' => $service->exportPdf($page, $days),
            'excel' => $service->exportExcel($page, $days),
            'posts-excel' => $service->exportPostsExcel($page, $days),
            default => throw new \InvalidArgumentException("Invalid format: {$format}"),
        };
        $this->info("✅ Export completed: {$url}");
        return self::SUCCESS;
    }
}
