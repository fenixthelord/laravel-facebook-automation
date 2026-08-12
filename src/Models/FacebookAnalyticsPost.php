<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property string $post_id
 * @property string|null $product_id
 * @property string|null $content
 * @property \Carbon\Carbon|null $published_at
 * @property \Carbon\Carbon|null $synced_at
 * @property int $likes_count
 * @property int $love_count
 * @property int $wow_count
 * @property int $haha_count
 * @property int $sad_count
 * @property int $angry_count
 * @property int $comments_count
 * @property int $shares_count
 * @property int $reach_count
 * @property int $impressions_count
 * @property int $clicks_count
 */
class FacebookAnalyticsPost extends Model
{
    use HasFactory;

    protected $table = 'facebook_analytics_posts';

    protected $fillable = [
        'page_id', 'post_id', 'product_id', 'content', 'published_at', 'synced_at',
        'likes_count', 'love_count', 'wow_count', 'haha_count', 'sad_count', 'angry_count',
        'comments_count', 'shares_count',
        'reach_count', 'impressions_count', 'clicks_count',
        'media', 'raw_data',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'synced_at' => 'datetime',
        'media' => 'array',
        'raw_data' => 'array',
        'reach_count' => 'integer',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(FacebookAnalyticsPage::class, 'page_id');
    }

    /**
     * Get the total reactions count (all types combined).
     */
    public function totalReactions(): int
    {
        return $this->likes_count
            + $this->love_count
            + $this->wow_count
            + $this->haha_count
            + $this->sad_count
            + $this->angry_count;
    }

    /**
     * Calculate engagement rate safely.
     * Formula: (reactions + comments + shares) / reach * 100
     * Returns 0.0 if reach is 0 to avoid division by zero.
     */
    public function engagementRate(): float
    {
        if ($this->reach_count === 0) {
            return 0.0;
        }

        $engagements = $this->totalReactions() + $this->comments_count + $this->shares_count;

        return round(($engagements / $this->reach_count) * 100, 2);
    }

    /**
     * Alias for backward compatibility.
     */
    public function engagement_rate(): float
    {
        return $this->engagementRate();
    }
}
