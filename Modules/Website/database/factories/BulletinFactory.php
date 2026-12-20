<?php

namespace Modules\Website\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Website\Models\Bulletin;

/**
 * @extends Factory<Bulletin>
 */
class BulletinFactory extends Factory
{
    protected $model = Bulletin::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'type' => 1,
            'subtitle' => null,
            'file' => 'website/bulletins/'.fake()->uuid().'.pdf',
            'file_size' => 120000,
            'publish_date' => now()->toDateString(),
            'show_on_home' => config('core.yes'),
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }

    public function hiddenFromHome(): static
    {
        return $this->state(['show_on_home' => config('core.no')]);
    }
}
