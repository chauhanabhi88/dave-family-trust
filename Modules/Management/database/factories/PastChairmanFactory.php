<?php

namespace Modules\Management\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Management\Models\PastChairman;

/**
 * @extends Factory<PastChairman>
 */
class PastChairmanFactory extends Factory
{
    protected $model = PastChairman::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'designation' => fake()->jobTitle(),
            'mobile' => '+91 98'.fake()->numerify('### #####'),
            'photo' => null,
            'photo_thumb' => null,
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }
}
