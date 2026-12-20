<?php

namespace Modules\Website\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Website\Models\Advertisement;

/**
 * @extends Factory<Advertisement>
 */
class AdvertisementFactory extends Factory
{
    protected $model = Advertisement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'advertiser_name' => fake()->company(),
            'image' => 'website/advertisements/'.fake()->uuid().'.jpg',
            'image_thumb' => null,
            'link_url' => 'https://example.com',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }

    public function expired(): static
    {
        return $this->state([
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
    }
}
