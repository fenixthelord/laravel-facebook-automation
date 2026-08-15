<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Facebook Analytics Report - {{ $page->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 20px; color: #333; }
        .header { border-bottom: 3px solid #3b82f6; padding-bottom: 15px; margin-bottom: 30px; }
        .header h1 { margin: 0; color: #1e40af; font-size: 24px; }
        .header p { margin: 5px 0 0; color: #666; font-size: 12px; }
        .stats-grid { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; width: 30%; }
        .stat-card h3 { margin: 0 0 8px; font-size: 11px; color: #64748b; text-transform: uppercase; }
        .stat-card .value { margin: 0; font-size: 22px; font-weight: bold; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        th { background: #3b82f6; color: white; }
        tr:nth-child(even) { background: #f1f5f9; }
        .note { margin: 10px 0 20px; font-size: 10px; color: #64748b; }
        .footer { margin-top: 40px; text-align: center; font-size: 10px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $companyName }} - Facebook Analytics Report</h1>
        <p>Page: {{ $page->name }} | Period: Last {{ $days }} days | Generated: {{ $generatedAt->format('Y-m-d H:i') }}</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><h3>Total Posts</h3><p class="value">{{ number_format($stats['total_posts']) }}</p></div>
        <div class="stat-card"><h3>Audience Volume</h3><p class="value">{{ number_format($stats['audience_volume']) }}</p></div>
        <div class="stat-card"><h3>Post Engagement Rate</h3><p class="value">{{ number_format($stats['avg_engagement_rate'], 2) }}%</p></div>
        <div class="stat-card"><h3>Total Reactions</h3><p class="value">{{ number_format($stats['total_reactions']) }}</p></div>
        <div class="stat-card"><h3>Messaging Response Rate</h3><p class="value">{{ number_format($stats['response_rate'], 1) }}%</p></div>
        <div class="stat-card"><h3>New Followers</h3><p class="value">{{ number_format($stats['followers_growth']) }}</p></div>
    </div>

    <p class="note">Audience Volume is the sum of daily unique Media Viewers when available, with legacy Reach used only as a historical fallback. Messaging Response Rate is separate from post engagement.</p>

    <h2>Daily Insights</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Media Viewers</th>
                <th>Media Views</th>
                <th>Legacy Reach</th>
                <th>Meta Engagement</th>
                <th>Messages</th>
                <th>Response Rate</th>
                <th>New Followers</th>
            </tr>
        </thead>
        <tbody>
            @foreach($insights as $insight)
                <tr>
                    <td>{{ $insight->date?->format('Y-m-d') }}</td>
                    <td>{{ $insight->total_media_viewers === null ? 'N/A' : number_format($insight->total_media_viewers) }}</td>
                    <td>{{ $insight->total_media_views === null ? 'N/A' : number_format($insight->total_media_views) }}</td>
                    <td>{{ $insight->total_reach === null ? 'N/A' : number_format($insight->total_reach) }}</td>
                    <td>{{ $insight->total_engagement === null ? 'N/A' : number_format($insight->total_engagement) }}</td>
                    <td>{{ $insight->messages_received === null ? 'N/A' : number_format($insight->messages_received) }}</td>
                    <td>{{ $insight->response_rate === null ? 'N/A' : $insight->response_rate.'%' }}</td>
                    <td>{{ $insight->new_followers === null ? 'N/A' : number_format($insight->new_followers) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Recent Posts</h2>
    <table>
        <thead>
            <tr>
                <th>Content</th>
                <th>Media Viewers</th>
                <th>Media Views</th>
                <th>Reactions</th>
                <th>Comments</th>
                <th>Shares</th>
                <th>Clicks</th>
                <th>Eng. Rate</th>
            </tr>
        </thead>
        <tbody>
            @foreach($posts->take(10) as $post)
                <tr>
                    <td>{{ Str::limit($post->content, 50) }}</td>
                    <td>{{ $post->media_viewers_count === null ? 'N/A' : number_format($post->media_viewers_count) }}</td>
                    <td>{{ $post->media_views_count === null ? 'N/A' : number_format($post->media_views_count) }}</td>
                    <td>{{ number_format($post->totalReactions()) }}</td>
                    <td>{{ number_format($post->comments_count) }}</td>
                    <td>{{ number_format($post->shares_count) }}</td>
                    <td>{{ $post->clicks_count === null ? 'N/A' : number_format($post->clicks_count) }}</td>
                    <td>{{ $post->engagementRate() }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Generated by Laravel Facebook Automation | {{ $companyName }}</div>
</body>
</html>
