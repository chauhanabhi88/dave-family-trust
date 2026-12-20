<?php

namespace Modules\Website\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Website\Models\ImportantDate;

/**
 * @extends Factory<ImportantDate>
 */
class ImportantDateFactory extends Factory
{
    protected $model = ImportantDate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date_label' => fake()->date('d M'),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'event_date' => now()->addDays(10)->toDateString(),
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }
}
