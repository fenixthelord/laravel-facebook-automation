<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookAnalyticsInsight extends Model
{
    protected $table = 'facebook_analytics_insights';

    protected $fillable = [
        'page_id',
        'date',
        'new_followers',
        'posts_published',
        'total_media_viewers',
        'total_media_views',
        'total_reach',
        'total_impressions',
        'total_engagement',
        'messages_received',
        'messages_replied',
        'response_rate',
        'avg_response_time',
        'breakdown',
    ];

    protected $casts = [
        'date' => 'date',
        'breakdown' => 'array',
        'new_followers' => 'integer',
        'posts_published' => 'integer',
        'total_media_viewers' => 'integer',
        'total_media_views' => 'integer',
        'total_reach' => 'integer',
        'total_impressions' => 'integer',
        'total_engagement' => 'integer',
        'messages_received' => 'integer',
        'messages_replied' => 'integer',
        'response_rate' => 'float',
        'avg_response_time' => 'float',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(FacebookAnalyticsPage::class, 'page_id');
    }

    public function audienceValue(): ?int
    {
        if ($this->total_media_viewers !== null) {
            return max(0, (int) $this->total_media_viewers);
        }

        if ($this->total_reach !== null) {
            return max(0, (int) $this->total_reach);
        }

        return null;
    }

    public function audienceCount(): int
    {
        return $this->audienceValue() ?? 0;
    }
}
