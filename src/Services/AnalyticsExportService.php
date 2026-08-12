<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Facades\Excel;

class AnalyticsExportService
{
    public function exportPdf(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $aggregator = app(AnalyticsAggregator::class);
        $stats = $aggregator->getDashboardStats($page, $days);

        $insights = $page->insights()
            ->where('date', '>=', now()->subDays($days))
            ->orderBy('date')
            ->get();

        $posts = $page->posts()
            ->where('published_at', '>=', now()->subDays($days))
            ->orderByDesc('published_at')
            ->get();

        $pdf = Pdf::loadView('facebook-automation::exports.pdf-report', [
            'page' => $page,
            'stats' => $stats,
            'insights' => $insights,
            'posts' => $posts,
            'days' => $days,
            'generatedAt' => now(),
            'companyName' => config('app.name', 'Laravel Facebook Automation'),
        ]);

        $disk = (string) config('facebook-automation.analytics.exports.disk', 'local');
        $pathPrefix = (string) config('facebook-automation.analytics.exports.path', 'exports/facebook-automation');
        $filename = "facebook-analytics-{$page->page_id}-" . now()->format('Y-m-d-His') . '.pdf';
        $path = "{$pathPrefix}/{$filename}";

        Storage::disk($disk)->put($path, $pdf->output());

        return Storage::disk($disk)->url($path);
    }

    public function exportExcel(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $disk = (string) config('facebook-automation.analytics.exports.disk', 'local');
        $pathPrefix = (string) config('facebook-automation.analytics.exports.path', 'exports/facebook-automation');
        $filename = "facebook-analytics-{$page->page_id}-" . now()->format('Y-m-d-His') . '.xlsx';
        $path = "{$pathPrefix}/{$filename}";

        Excel::store(
            new class($page, $days) implements FromCollection, WithHeadings, WithMapping {
                public function __construct(
                    protected FacebookAnalyticsPage $page,
                    protected int $days
                ) {}

                public function collection()
                {
                    return $this->page->insights()
                        ->where('date', '>=', now()->subDays($this->days))
                        ->orderBy('date')
                        ->get();
                }

                public function headings(): array
                {
                    return [
                        'Date',
                        'New Followers',
                        'Posts Published',
                        'Total Reach (Unique)',
                        'Total Impressions',
                        'Total Engagement',
                        'Messages Received',
                        'Messages Replied',
                        'Response Rate %',
                        'Avg Response Time (min)',
                    ];
                }

                public function map($row): array
                {
                    return [
                        $row->date->format('Y-m-d'),
                        $row->new_followers,
                        $row->posts_published,
                        $row->total_reach,
                        $row->total_impressions,
                        $row->total_engagement,
                        $row->messages_received,
                        $row->messages_replied,
                        $row->response_rate,
                        $row->avg_response_time,
                    ];
                }
            },
            $path,
            $disk
        );

        return Storage::disk($disk)->url($path);
    }

    public function exportPostsExcel(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $disk = (string) config('facebook-automation.analytics.exports.disk', 'local');
        $pathPrefix = (string) config('facebook-automation.analytics.exports.path', 'exports/facebook-automation');
        $filename = "facebook-posts-{$page->page_id}-" . now()->format('Y-m-d-His') . '.xlsx';
        $path = "{$pathPrefix}/{$filename}";

        Excel::store(
            new class($page, $days) implements FromCollection, WithHeadings, WithMapping {
                public function __construct(
                    protected FacebookAnalyticsPage $page,
                    protected int $days
                ) {}

                public function collection()
                {
                    return $this->page->posts()
                        ->where('published_at', '>=', now()->subDays($this->days))
                        ->orderByDesc('published_at')
                        ->get();
                }

                public function headings(): array
                {
                    return [
                        'Post ID',
                        'Content',
                        'Published At',
                        'Reach',
                        'Impressions',
                        'Likes',
                        'Comments',
                        'Shares',
                        'Clicks',
                        'Engagement Rate %',
                    ];
                }

                public function map($row): array
                {
                    return [
                        $row->post_id,
                        $row->content,
                        $row->published_at?->format('Y-m-d H:i'),
                        $row->reach_count,
                        $row->impressions_count,
                        $row->likes_count,
                        $row->comments_count,
                        $row->shares_count,
                        $row->clicks_count,
                        $row->engagementRate(),
                    ];
                }
            },
            $path,
            $disk
        );

        return Storage::disk($disk)->url($path);
    }
}
