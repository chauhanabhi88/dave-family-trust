<?php

namespace Modules\Website\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Website\Models\TravelDistance;

/**
 * @extends Factory<TravelDistance>
 */
class TravelDistanceFactory extends Factory
{
    protected $model = TravelDistance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'city' => fake()->unique()->city(),
            'distance_km' => fake()->numberBetween(20, 900),
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }
}
