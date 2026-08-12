<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacebookAnalyticsPage extends Model
{
    protected $fillable = [
        'page_id',
        'name',
        'category',
        'followers_count',
        'access_token',
        'is_active',
    ];

    protected $casts = [
        'followers_count' => 'integer',
        'is_active' => 'boolean',
        'access_token' => 'encrypted',
    ];

    public function insights(): HasMany
    {
        return $this->hasMany(FacebookAnalyticsInsight::class, 'page_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(FacebookAnalyticsPost::class, 'page_id');
    }
}