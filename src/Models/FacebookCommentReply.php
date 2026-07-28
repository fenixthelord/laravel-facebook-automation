<?php

namespace Fenixthelord\FacebookAutomation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookCommentReply extends Model
{
    protected $table = 'facebook_automation_comment_replies';

    protected $fillable = [
        'facebook_auto_reply_id',
        'page_id',
        'post_id',
        'comment_id',
        'sender_id',
        'sender_name',
        'comment_message',
        'private_reply_message',
        'public_reply_message',
        'status',
        'meta_response',
        'error_message',
        'private_sent_at',
        'public_sent_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'meta_response' => 'array',
            'private_sent_at' => 'datetime',
            'public_sent_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function autoReply(): BelongsTo
    {
        return $this->belongsTo(FacebookAutoReply::class, 'facebook_auto_reply_id');
    }
}
