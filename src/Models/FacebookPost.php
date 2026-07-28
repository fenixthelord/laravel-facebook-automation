<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FacebookPost extends Model
{
    public const SOURCE_AUTOMATION = 'automation';

    public const SOURCE_MANUAL = 'manual';

    public const STATUS_PENDING_GENERATION = 'pending_generation';

    public const STATUS_GENERATING = 'generating';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_GENERATED = 'generated';

    public const STATUS_PUBLISHING = 'publishing';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FAILED = 'failed';

    protected $table = 'facebook_automation_posts';

    protected $fillable = [
        'subject_type',
        'subject_id',
        'facebook_auto_reply_id',
        'source',
        'status',
        'automation_key',
        'auto_publish',
        'caption',
        'link_comment_message',
        'public_reply_message',
        'private_reply_message',
        'keywords',
        'product_snapshot',
        'generation_provider',
        'generation_model',
        'generation_response_id',
        'generation_meta',
        'facebook_post_id',
        'facebook_permalink_url',
        'facebook_link_comment_id',
        'meta_response',
        'link_comment_meta',
        'publish_attempts',
        'error_message',
        'link_comment_error',
        'scheduled_for',
        'generated_at',
        'published_at',
        'link_comment_posted_at',
    ];

    protected function casts(): array
    {
        return [
            'auto_publish' => 'boolean',
            'keywords' => 'array',
            'product_snapshot' => 'array',
            'generation_meta' => 'array',
            'meta_response' => 'array',
            'link_comment_meta' => 'array',
            'publish_attempts' => 'integer',
            'scheduled_for' => 'datetime',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
            'link_comment_posted_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'subject_type', 'subject_id');
    }

    public function autoReply(): BelongsTo
    {
        return $this->belongsTo(FacebookAutoReply::class, 'facebook_auto_reply_id');
    }

    public function scopeDueForPublishing(Builder $query): Builder
    {
        return $query
            ->where('auto_publish', true)
            ->where('status', self::STATUS_GENERATED)
            ->whereNull('facebook_post_id')
            ->where(function (Builder $query): void {
                $query->whereNull('scheduled_for')->orWhere('scheduled_for', '<=', now());
            });
    }

    public function canBeGenerated(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING_GENERATION,
            self::STATUS_DRAFT,
            self::STATUS_GENERATED,
            self::STATUS_FAILED,
        ], true) && $this->facebook_post_id === null;
    }

    public function canBePublished(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_GENERATED,
            self::STATUS_FAILED,
        ], true) && $this->facebook_post_id === null && filled($this->caption);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_GENERATION => 'Waiting for generation',
            self::STATUS_GENERATING => 'Generating',
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_GENERATED => 'Ready',
            self::STATUS_PUBLISHING => 'Publishing',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_FAILED => 'Failed',
            default => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_DRAFT => 'gray',
            self::STATUS_GENERATED => 'info',
            self::STATUS_GENERATING, self::STATUS_PUBLISHING => 'warning',
            default => 'gray',
        };
    }

    public function subjectLabel(): string
    {
        return (string) data_get($this->product_snapshot, 'name', "{$this->subject_type} #{$this->subject_id}");
    }
}
