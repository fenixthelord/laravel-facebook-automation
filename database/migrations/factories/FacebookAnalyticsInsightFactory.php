<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Database\Factories;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacebookAnalyticsInsightFactory extends Factory
{
    protected $model = FacebookAnalyticsInsight::class;

    public function definition(): array
    {
        return [
            'page_id' => FacebookAnalyticsPage::factory(),
            'date' => Carbon::today()->subDays($this->faker->numberBetween(1, 30)),
            'breakdown' => null,
            'response_rate' => $this->faker->randomFloat(2, 0, 100),
            'avg_response_time' => $this->faker->randomFloat(2, 0, 60),
            'new_followers' => $this->faker->numberBetween(0, 100),
            'posts_published' => $this->faker->numberBetween(0, 10),
            'total_reach' => $this->faker->numberBetween(100, 10000),
            'total_impressions' => $this->faker->numberBetween(200, 20000),
            'total_engagement' => $this->faker->numberBetween(10, 1000),
            'messages_received' => $this->faker->numberBetween(0, 100),
            'messages_replied' => $this->faker->numberBetween(0, 100),
        ];
    }
}