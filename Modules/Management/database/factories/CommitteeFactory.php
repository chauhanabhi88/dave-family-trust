<?php

namespace Modules\Management\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Management\Models\Committee;

/**
 * @extends Factory<Committee>
 */
class CommitteeFactory extends Factory
{
    protected $model = Committee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = ucfirst(fake()->unique()->words(2, true)).' Committee',
            'slug' => Str::slug($name),
            'description' => '<p>'.fake()->sentence().'</p>',
            'meta_title' => null,
            'meta_description' => null,
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function disabled(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }
}
