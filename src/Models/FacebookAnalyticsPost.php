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
        'reach_count',
        'impressions_count',
        'clicks_count',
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
        'reach_count' => 'integer',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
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
        return $this->likes_count
            + $this->love_count
            + $this->wow_count
            + $this->haha_count
            + $this->sad_count
            + $this->angry_count;
    }

    public function engagementRate(): float
    {
        if ($this->reach_count === 0) {
            return 0.0;
        }

        $engagements = $this->totalReactions() + $this->comments_count + $this->shares_count;

        return round(($engagements / $this->reach_count) * 100, 2);
    }

    public function engagement_rate(): float
    {
        return $this->engagementRate();
    }
}