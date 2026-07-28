<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Models\AutomationSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SettingsRepository
{
    public function get(string $key, mixed $default = null): mixed
    {
        $fallback = data_get(config('facebook-automation', []), $key, $default);

        if (! $this->tableExists()) {
            return $fallback;
        }

        $record = AutomationSetting::query()->where('key', $key)->first();

        if (! $record) {
            return $fallback;
        }

        return $this->decode($record->value, $fallback);
    }

    public function set(string $key, mixed $value): void
    {
        if (! $this->tableExists()) {
            return;
        }

        AutomationSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
        );
    }

    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOL);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function array(string $key, array $default = []): array
    {
        $value = $this->get($key, $default);

        return is_array($value) ? $value : $default;
    }

    public function seedDefaults(): void
    {
        $defaults = [
            'enabled' => config('facebook-automation.enabled', true),
            'features.automatic_posts' => config('facebook-automation.features.automatic_posts', true),
            'features.ai_generation' => config('facebook-automation.features.ai_generation', true),
            'features.template_fallback' => config('facebook-automation.features.template_fallback', true),
            'features.private_replies' => config('facebook-automation.features.private_replies', true),
            'features.public_replies' => config('facebook-automation.features.public_replies', true),
            'features.link_comment' => config('facebook-automation.features.link_comment', true),
            'schedule.mode' => config('facebook-automation.schedule.mode', 'review'),
            'schedule.timezone' => config('facebook-automation.schedule.timezone', 'UTC'),
            'schedule.times' => config('facebook-automation.schedule.times', []),
            'schedule.prepare_minutes' => config('facebook-automation.schedule.prepare_minutes', 30),
            'schedule.grace_minutes' => config('facebook-automation.schedule.grace_minutes', 15),
            'schedule.repeat_days' => config('facebook-automation.schedule.repeat_days', 30),
            'schedule.include_out_of_stock' => config('facebook-automation.schedule.include_out_of_stock', false),
            'content.max_images' => config('facebook-automation.content.max_images', 4),
            'content.style_prompt' => config('facebook-automation.content.style_prompt'),
            'content.public_reply_template' => config('facebook-automation.content.public_reply_template'),
            'content.link_comment_template' => config('facebook-automation.content.link_comment_template'),
        ];

        foreach ($defaults as $key => $value) {
            if (! AutomationSetting::query()->where('key', $key)->exists()) {
                $this->set($key, $value);
            }
        }
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('facebook_automation_settings');
        } catch (Throwable) {
            return false;
        }
    }

    private function decode(?string $value, mixed $fallback): mixed
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return $value;
        }
    }
}
