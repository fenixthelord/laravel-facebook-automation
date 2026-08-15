<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookAnalyticsPost extends Model
{
    protected $fillable = [
        'post_id',
        'page_id',
        'content',
        'published_at',
        'synced_at',
        'media',
        'raw_data',
        'media_viewers_count',
        'media_views_count',
        'reach_count',
        'impressions_count',
        'clicks_count',
        'meta_engagements_count',
        'reactions_count',
        'likes_count',
        'love_count',
        'wow_count',
        'haha_count',
        'sad_count',
        'angry_count',
        'comments_count',
        'shares_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'synced_at' => 'datetime',
        'media' => 'array',
        'raw_data' => 'array',
        'media_viewers_count' => 'integer',
        'media_views_count' => 'integer',
        'reach_count' => 'integer',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
        'meta_engagements_count' => 'integer',
        'reactions_count' => 'integer',
        'likes_count' => 'integer',
        'love_count' => 'integer',
        'wow_count' => 'integer',
        'haha_count' => 'integer',
        'sad_count' => 'integer',
        'angry_count' => 'integer',
        'comments_count' => 'integer',
        'shares_count' => 'integer',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(FacebookAnalyticsPage::class, 'page_id');
    }

    public function totalReactions(): int
    {
        if ($this->reactions_count !== null) {
            return max(0, (int) $this->reactions_count);
        }

        return max(0, (int) $this->likes_count)
            + max(0, (int) $this->love_count)
            + max(0, (int) $this->wow_count)
            + max(0, (int) $this->haha_count)
            + max(0, (int) $this->sad_count)
            + max(0, (int) $this->angry_count);
    }

    public function calculatedEngagements(): int
    {
        return $this->totalReactions()
            + max(0, (int) $this->comments_count)
            + max(0, (int) $this->shares_count)
            + max(0, (int) $this->clicks_count);
    }

    public function audienceCount(): int
    {
        if ($this->media_viewers_count !== null) {
            return max(0, (int) $this->media_viewers_count);
        }

        return max(0, (int) ($this->reach_count ?? 0));
    }

    public function engagementRate(): float
    {
        $audience = $this->audienceCount();

        if ($audience === 0) {
            return 0.0;
        }

        return round(($this->calculatedEngagements() / $audience) * 100, 2);
    }

    public function getEngagementRateAttribute(): float
    {
        return $this->engagementRate();
    }

    public function engagement_rate(): float
    {
        return $this->engagementRate();
    }
}
