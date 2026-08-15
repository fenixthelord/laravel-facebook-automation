<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Services\FacebookAutomationManager;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Console\Command;
use Throwable;

class PrepareCommand extends Command
{
    protected $signature = 'facebook-automation:prepare
        {--force : Create a post immediately without checking configured slots}
        {--product= : Force a specific product ID}
        {--publish : Publish a forced post immediately after generation}';

    protected $description = 'Prepare an upcoming Facebook product post before its scheduled publish time.';

    public function handle(FacebookAutomationManager $manager): int
    {
        try {
            $productId = $this->option('product');
            $post = $manager->dispatchDueAutomation(
                force: (bool) $this->option('force'),
                forcedProductId: filled($productId) ? (string) $productId : null,
                publishForcedPost: (bool) $this->option('publish'),
            );

            if (! $post) {
                $this->line('No Facebook automation post is due.');

                return self::SUCCESS;
            }

            $this->info("Facebook automation post #{$post->id} was queued for preparation.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error(SecretRedactor::exception($exception));
            report($exception);

            return self::FAILURE;
        }
    }
}
