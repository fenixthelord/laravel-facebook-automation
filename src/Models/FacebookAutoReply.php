<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FacebookAutoReply extends Model
{
    protected $table = 'facebook_automation_auto_replies';

    protected $fillable = [
        'name',
        'post_id',
        'keywords',
        'private_message',
        'public_message',
        'is_active',
        'priority',
        'sent_count',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'is_active' => 'boolean',
            'priority' => 'integer',
            'sent_count' => 'integer',
            'last_sent_at' => 'datetime',
        ];
    }

    public function commentReplies(): HasMany
    {
        return $this->hasMany(FacebookCommentReply::class, 'facebook_auto_reply_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function matchingForComment(?string $postId, string $commentMessage): ?self
    {
        $normalized = self::normalizeText($commentMessage);

        return self::query()
            ->active()
            ->where(function (Builder $query) use ($postId): void {
                $query->whereNull('post_id')->orWhere('post_id', '');

                if (filled($postId)) {
                    $query->orWhere('post_id', $postId);
                }
            })
            ->orderByRaw('CASE WHEN post_id = ? THEN 0 ELSE 1 END', [(string) $postId])
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->first(fn (self $reply): bool => $reply->matchesComment($normalized));
    }

    public function matchesComment(string $normalizedComment): bool
    {
        foreach ($this->normalizedKeywords() as $keyword) {
            if ($keyword === '*') {
                return true;
            }

            if ($keyword === '.' && $normalizedComment === '.') {
                return true;
            }

            if ($keyword !== '.' && Str::contains($normalizedComment, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public function normalizedKeywords(): array
    {
        $keywords = is_array($this->keywords) && $this->keywords !== []
            ? $this->keywords
            : ['*'];

        return collect($keywords)
            ->map(fn (mixed $keyword): string => self::normalizeText((string) $keyword))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public static function normalizeText(string $text): string
    {
        $text = trim(mb_strtolower($text, 'UTF-8'));

        return preg_replace('/\s+/u', ' ', $text) ?: '';
    }
}
