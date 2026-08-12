<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Database\Factories;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacebookAnalyticsPostFactory extends Factory
{
    protected $model = FacebookAnalyticsPost::class;

    public function definition(): array
    {
        return [
            'post_id' => (string) $this->faker->unique()->randomNumber(8),
            'page_id' => FacebookAnalyticsPage::factory(),
            'content' => $this->faker->sentence(),
            'published_at' => Carbon::now()->subDays($this->faker->numberBetween(1, 30)),
            'synced_at' => now(),
            'media' => null,
            'raw_data' => null,
            'reach_count' => $this->faker->numberBetween(100, 10000),
            'impressions_count' => $this->faker->numberBetween(200, 20000),
            'clicks_count' => $this->faker->numberBetween(0, 500),
            'likes_count' => $this->faker->numberBetween(0, 500),
            'love_count' => $this->faker->numberBetween(0, 100),
            'wow_count' => $this->faker->numberBetween(0, 50),
            'haha_count' => $this->faker->numberBetween(0, 50),
            'sad_count' => $this->faker->numberBetween(0, 20),
            'angry_count' => $this->faker->numberBetween(0, 20),
            'comments_count' => $this->faker->numberBetween(0, 200),
            'shares_count' => $this->faker->numberBetween(0, 100),
        ];
    }
}