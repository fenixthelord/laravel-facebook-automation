<?php

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Jobs\PublishFacebookPostJob;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Illuminate\Console\Command;

class PublishDueCommand extends Command
{
    protected $signature = 'facebook-automation:publish-due {--limit=10}';

    protected $description = 'Queue prepared Facebook posts whose publish time has arrived.';

    public function handle(): int
    {
        $limit = min(50, max(1, (int) $this->option('limit')));
        $posts = FacebookPost::query()->dueForPublishing()->orderBy('scheduled_for')->limit($limit)->get();

        foreach ($posts as $post) {
            PublishFacebookPostJob::dispatch($post->id);
        }

        $this->info("Queued {$posts->count()} due Facebook post(s).");

        return self::SUCCESS;
    }
}
