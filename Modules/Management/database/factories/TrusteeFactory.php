<?php

namespace Modules\Management\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Management\Models\Trustee;

/**
 * @extends Factory<Trustee>
 */
class TrusteeFactory extends Factory
{
    protected $model = Trustee::class;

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
            'show_on_home' => config('core.no'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }

    public function onHome(): static
    {
        return $this->state(['show_on_home' => config('core.yes')]);
    }
}
