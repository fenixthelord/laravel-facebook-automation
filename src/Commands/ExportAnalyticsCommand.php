<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsExportService;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class ExportAnalyticsCommand extends Command
{
    protected $signature = 'facebook-automation:analytics:export {--page=} {--days=30} {--format=pdf}';

    protected $description = 'Export Facebook analytics report (pdf, excel, posts-excel).';

    public function handle(AnalyticsExportService $service): int
    {
        if (! config('facebook-automation.analytics.exports.enabled', true)) {
            $this->error('Analytics exports are disabled via config.');

            return self::FAILURE;
        }

        $pageId = trim((string) $this->option('page'));
        $days = max(1, min(365, (int) $this->option('days')));
        $format = trim((string) $this->option('format'));

        if ($pageId === '') {
            $this->error('Please provide --page.');

            return self::FAILURE;
        }

        $page = FacebookAnalyticsPage::query()->where('page_id', $pageId)->first();

        if (! $page) {
            $this->error("Page {$pageId} was not found.");

            return self::FAILURE;
        }

        try {
            $url = match ($format) {
                'pdf' => $service->exportPdf($page, $days),
                'excel' => $service->exportExcel($page, $days),
                'posts-excel' => $service->exportPostsExcel($page, $days),
                default => throw new InvalidArgumentException("Invalid export format: {$format}"),
            };
        } catch (Throwable $exception) {
            $this->error(SecretRedactor::exception($exception));
            report($exception);

            return self::FAILURE;
        }

        $this->info("Export completed: {$url}");

        return self::SUCCESS;
    }
}
