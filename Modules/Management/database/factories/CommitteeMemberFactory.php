<?php

namespace Modules\Management\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Management\Models\Committee;
use Modules\Management\Models\CommitteeMember;

/**
 * @extends Factory<CommitteeMember>
 */
class CommitteeMemberFactory extends Factory
{
    protected $model = CommitteeMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'committee_id' => Committee::factory(),
            'name' => fake()->name(),
            'role' => 'Member',
            'mobile' => null,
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
