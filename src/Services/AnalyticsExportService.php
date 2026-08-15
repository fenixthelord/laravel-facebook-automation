<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class AnalyticsExportService
{
    public function exportPdf(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $this->ensureEnabled();
        $days = $this->normalizeDays($days);
        $stats = app(AnalyticsAggregator::class)->getDashboardStats($page, $days);

        $insights = $page->insights()
            ->where('date', '>=', now()->subDays($days)->format('Y-m-d'))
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

        return $this->store('facebook-analytics', $page, 'pdf', $pdf->output());
    }

    public function exportExcel(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $this->ensureEnabled();
        $days = $this->normalizeDays($days);
        $disk = $this->disk();
        $path = $this->path('facebook-analytics', $page, 'xlsx');

        Excel::store(
            new class($page, $days) implements FromCollection, WithHeadings, WithMapping {
                public function __construct(
                    protected FacebookAnalyticsPage $page,
                    protected int $days,
                ) {}

                public function collection()
                {
                    return $this->page->insights()
                        ->where('date', '>=', now()->subDays($this->days)->format('Y-m-d'))
                        ->orderBy('date')
                        ->get();
                }

                public function headings(): array
                {
                    return [
                        'Date',
                        'New Followers',
                        'Posts Published',
                        'Media Viewers (Unique)',
                        'Media Views',
                        'Legacy Reach',
                        'Legacy Impressions',
                        'Meta Engagement',
                        'Messages Received',
                        'Messages Replied',
                        'Messaging Response Rate %',
                        'Avg Messaging Response Time (min)',
                    ];
                }

                public function map($row): array
                {
                    return [
                        $row->date?->format('Y-m-d'),
                        $row->new_followers,
                        $row->posts_published,
                        $row->total_media_viewers,
                        $row->total_media_views,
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
            $disk,
        );

        return Storage::disk($disk)->url($path);
    }

    public function exportPostsExcel(FacebookAnalyticsPage $page, int $days = 30): string
    {
        $this->ensureEnabled();
        $days = $this->normalizeDays($days);
        $disk = $this->disk();
        $path = $this->path('facebook-posts', $page, 'xlsx');

        Excel::store(
            new class($page, $days) implements FromCollection, WithHeadings, WithMapping {
                public function __construct(
                    protected FacebookAnalyticsPage $page,
                    protected int $days,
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
                        'Media Viewers (Unique)',
                        'Media Views',
                        'Legacy Reach',
                        'Legacy Impressions',
                        'Reactions',
                        'Likes',
                        'Comments',
                        'Shares',
                        'Clicks',
                        'Calculated Engagements',
                        'Meta Engagements',
                        'Engagement Rate %',
                    ];
                }

                public function map($row): array
                {
                    return [
                        $row->post_id,
                        $row->content,
                        $row->published_at?->format('Y-m-d H:i'),
                        $row->media_viewers_count,
                        $row->media_views_count,
                        $row->reach_count,
                        $row->impressions_count,
                        $row->totalReactions(),
                        $row->likes_count,
                        $row->comments_count,
                        $row->shares_count,
                        $row->clicks_count,
                        $row->calculatedEngagements(),
                        $row->meta_engagements_count,
                        $row->engagementRate(),
                    ];
                }
            },
            $path,
            $disk,
        );

        return Storage::disk($disk)->url($path);
    }

    private function ensureEnabled(): void
    {
        if (! config('facebook-automation.analytics.exports.enabled', true)) {
            throw new RuntimeException('Facebook analytics exports are disabled.');
        }
    }

    private function normalizeDays(int $days): int
    {
        return max(1, min(365, $days));
    }

    private function disk(): string
    {
        return (string) config('facebook-automation.analytics.exports.disk', 'local');
    }

    private function path(string $prefix, FacebookAnalyticsPage $page, string $extension): string
    {
        $pathPrefix = trim((string) config(
            'facebook-automation.analytics.exports.path',
            'exports/facebook-automation',
        ), '/');
        $filename = "{$prefix}-{$page->page_id}-".now()->format('Y-m-d-His').".{$extension}";

        return $pathPrefix !== '' ? "{$pathPrefix}/{$filename}" : $filename;
    }

    private function store(
        string $prefix,
        FacebookAnalyticsPage $page,
        string $extension,
        string $contents,
    ): string
    {
        $disk = $this->disk();
        $path = $this->path($prefix, $page, $extension);
        Storage::disk($disk)->put($path, $contents);

        return Storage::disk($disk)->url($path);
    }
}
