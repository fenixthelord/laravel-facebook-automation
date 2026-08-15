<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Contracts\ProductProvider;
use Fenixthelord\FacebookAutomation\Services\FacebookGraphClient;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DoctorCommand extends Command
{
    protected $signature = 'facebook-automation:doctor {--facebook : Call Meta Graph API to validate the Page token}';

    protected $description = 'Check package configuration, database, routes, queue, product integration, and Meta credentials.';

    public function handle(ProductProvider $products, FacebookGraphClient $graph): int
    {
        $rows = [
            ['Package enabled', config('facebook-automation.enabled') ? 'yes' : 'no'],
            ['Settings table', Schema::hasTable('facebook_automation_settings') ? 'ok' : 'missing'],
            ['Posts table', Schema::hasTable('facebook_automation_posts') ? 'ok' : 'missing'],
            ['Queue connection', (string) config('queue.default')],
            ['Queue name', (string) config('facebook-automation.queue.name')],
            ['Schedule timezone', (string) config('facebook-automation.schedule.timezone')],
            ['Webhook route', Route::has('facebook-automation.webhook') ? route('facebook-automation.webhook') : 'missing'],
            ['Page ID', filled(config('facebook-automation.graph.page_id')) ? 'loaded' : 'missing'],
            ['Page token', filled(config('facebook-automation.graph.page_access_token')) ? 'loaded' : 'missing'],
            ['App secret', filled(config('facebook-automation.graph.app_secret')) ? 'loaded' : 'missing'],
            ['OpenAI key', filled(config('facebook-automation.openai.api_key')) ? 'loaded' : 'not configured (optional)'],
        ];

        try {
            $candidate = $products->select();
            $rows[] = ['Product provider', $candidate ? "ok: {$candidate->name}" : 'no eligible product'];
        } catch (Throwable $exception) {
            $rows[] = ['Product provider', 'error: '.SecretRedactor::exception($exception)];
        }

        if ((bool) $this->option('facebook')) {
            try {
                $response = $graph->get('me', ['fields' => 'id,name']);
                $rows[] = ['Meta token test', $response->successful()
                    ? 'ok: '.(string) $response->json('name')
                    : 'failed: HTTP '.$response->status()];
            } catch (Throwable $exception) {
                $rows[] = ['Meta token test', 'error: '.SecretRedactor::exception($exception)];
            }
        }

        $this->table(['Check', 'Result'], $rows);

        return collect($rows)->contains(
            fn (array $row): bool => str_contains($row[1], 'error') || str_contains($row[1], 'missing'),
        ) ? self::FAILURE : self::SUCCESS;
    }
}
