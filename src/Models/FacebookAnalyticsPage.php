<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $page_id
 * @property string $name
 * @property string|null $category
 * @property int $followers_count
 * @property string $access_token
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class FacebookAnalyticsPage extends Model
{
    use HasFactory;

    protected $table = 'facebook_analytics_pages';

    protected $fillable = [
        'page_id',
        'name',
        'category',
        'followers_count',
        'access_token',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'access_token' => 'encrypted',
        'followers_count' => 'integer',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(FacebookAnalyticsPost::class, 'page_id');
    }

    public function insights(): HasMany
    {
        return $this->hasMany(FacebookAnalyticsInsight::class, 'page_id');
    }

    /**
     * Scope active pages only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
