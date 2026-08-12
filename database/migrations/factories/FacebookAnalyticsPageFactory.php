<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Database\Factories;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacebookAnalyticsPageFactory extends Factory
{
    protected $model = FacebookAnalyticsPage::class;

    public function definition(): array
    {
        return [
            'page_id' => (string) $this->faker->unique()->randomNumber(8),
            'name' => $this->faker->company(),
            'category' => $this->faker->word(),
            'followers_count' => $this->faker->numberBetween(100, 100000),
            'access_token' => 'test_token_' . $this->faker->uuid(),
            'is_active' => true,
        ];
    }
}