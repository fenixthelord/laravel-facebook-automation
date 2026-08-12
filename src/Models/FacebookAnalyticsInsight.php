<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property \Carbon\Carbon $date
 * @property int $new_followers
 * @property int $posts_published
 * @property int $total_reach
 * @property int $total_impressions
 * @property int $total_engagement
 * @property int $messages_received
 * @property int $messages_replied
 * @property float $response_rate
 * @property float $avg_response_time
 */
class FacebookAnalyticsInsight extends Model
{
    use HasFactory;

    protected $table = 'facebook_analytics_insights';

    protected $fillable = [
        'page_id', 'date', 'new_followers', 'posts_published',
        'total_reach', 'total_impressions', 'total_engagement',
        'messages_received', 'messages_replied',
        'response_rate', 'avg_response_time', 'breakdown',
    ];

    protected $casts = [
        'date' => 'date',
        'breakdown' => 'array',
        'response_rate' => 'float',
        'avg_response_time' => 'float',
        'new_followers' => 'integer',
        'posts_published' => 'integer',
        'total_reach' => 'integer',
        'total_impressions' => 'integer',
        'total_engagement' => 'integer',
        'messages_received' => 'integer',
        'messages_replied' => 'integer',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(FacebookAnalyticsPage::class, 'page_id');
    }
}
