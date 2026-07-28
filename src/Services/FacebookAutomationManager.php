<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Carbon\CarbonImmutable;
use DateTimeZone;
use Fenixthelord\FacebookAutomation\Contracts\ProductProvider;
use Fenixthelord\FacebookAutomation\Jobs\PrepareFacebookPostJob;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class FacebookAutomationManager
{
    public function __construct(
        private readonly ProductProvider $products,
        private readonly SettingsRepository $settings,
    ) {
    }

    public function dispatchDueAutomation(
        bool $force = false,
        ?string $forcedProductId = null,
        bool $publishForcedPost = false,
    ): ?FacebookPost {
        if (! $force && (! $this->settings->bool('enabled', true) || ! $this->settings->bool('features.automatic_posts', true))) {
            return null;
        }

        $slot = $force ? null : $this->resolvePreparationSlot();

        if (! $force && $slot === null) {
            return null;
        }

        $automationKey = $slot['key'] ?? null;
        $scheduledFor = $slot['scheduled_for'] ?? now();
        $mode = (string) $this->settings->get('schedule.mode', 'review');
        $autoPublish = $force ? $publishForcedPost : $mode === 'automatic';

        try {
            $post = DB::transaction(function () use ($automationKey, $scheduledFor, $autoPublish, $forcedProductId): ?FacebookPost {
                if ($automationKey !== null) {
                    $existing = FacebookPost::query()
                        ->where('automation_key', $automationKey)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        return null;
                    }
                }

                $product = $this->products->select($forcedProductId);

                if (! $product) {
                    Log::warning('FACEBOOK_AUTOMATION_NO_ELIGIBLE_PRODUCT', [
                        'automation_key' => $automationKey,
                        'forced_product_id' => $forcedProductId,
                    ]);

                    return null;
                }

                return FacebookPost::query()->create([
                    'subject_type' => $product->subjectType,
                    'subject_id' => $product->subjectId,
                    'source' => $automationKey === null ? FacebookPost::SOURCE_MANUAL : FacebookPost::SOURCE_AUTOMATION,
                    'status' => FacebookPost::STATUS_PENDING_GENERATION,
                    'automation_key' => $automationKey,
                    'auto_publish' => $autoPublish,
                    'scheduled_for' => $scheduledFor,
                    'product_snapshot' => $product->snapshot(),
                ]);
            }, 3);
        } catch (QueryException $e) {
            if ($automationKey !== null && str_contains(strtolower($e->getMessage()), 'unique')) {
                return null;
            }

            throw $e;
        }

        if ($post) {
            PrepareFacebookPostJob::dispatch($post->id);
        }

        return $post;
    }

    public function createForProduct(
        string|int $productId,
        ?CarbonImmutable $scheduledFor = null,
        bool $autoPublish = false,
    ): FacebookPost {
        $product = $this->products->find($productId);

        if (! $product) {
            throw new InvalidArgumentException("Product {$productId} was not found by the configured product provider.");
        }

        $post = FacebookPost::query()->create([
            'subject_type' => $product->subjectType,
            'subject_id' => $product->subjectId,
            'source' => FacebookPost::SOURCE_MANUAL,
            'status' => FacebookPost::STATUS_PENDING_GENERATION,
            'auto_publish' => $autoPublish,
            'scheduled_for' => $scheduledFor,
            'product_snapshot' => $product->snapshot(),
        ]);

        PrepareFacebookPostJob::dispatch($post->id);

        return $post;
    }

    public function resolvePreparationSlot(?CarbonImmutable $now = null): ?array
    {
        $timezone = trim((string) $this->settings->get('schedule.timezone', config('facebook-automation.schedule.timezone', 'UTC')));

        try {
            new DateTimeZone($timezone);
        } catch (Throwable) {
            throw new InvalidArgumentException("Invalid Facebook automation timezone: {$timezone}");
        }

        $localNow = ($now ?? CarbonImmutable::now('UTC'))->setTimezone($timezone);
        $prepareMinutes = min(1440, max(0, $this->settings->int('schedule.prepare_minutes', 30)));
        $graceMinutes = min(60, max(1, $this->settings->int('schedule.grace_minutes', 15)));
        $times = collect($this->settings->array('schedule.times', []))
            ->map(fn (mixed $time): string => trim((string) $time))
            ->filter(fn (string $time): bool => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1)
            ->unique()
            ->sort()
            ->values();

        foreach ([$localNow->startOfDay(), $localNow->addDay()->startOfDay()] as $candidateDate) {
            foreach ($times as $time) {
                $slotLocal = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    $candidateDate->format('Y-m-d') . ' ' . $time,
                    $timezone,
                );

                if (! $slotLocal) {
                    continue;
                }

                $preparationStartsAt = $slotLocal->subMinutes($prepareMinutes);
                $catchUpEndsAt = $slotLocal->addMinutes($graceMinutes);

                if ($localNow->lessThan($preparationStartsAt) || $localNow->greaterThan($catchUpEndsAt)) {
                    continue;
                }

                $key = $slotLocal->format('Y-m-d@H:i');

                if (FacebookPost::query()->where('automation_key', $key)->exists()) {
                    continue;
                }

                return [
                    'key' => $key,
                    'scheduled_for' => $slotLocal->setTimezone((string) config('app.timezone', 'UTC')),
                    'timezone' => $timezone,
                    'local_time' => $slotLocal,
                    'preparation_starts_at' => $preparationStartsAt,
                    'prepare_minutes' => $prepareMinutes,
                ];
            }
        }

        return null;
    }
}
