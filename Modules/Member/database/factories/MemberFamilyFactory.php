<?php

namespace Modules\Member\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

/**
 * @extends Factory<MemberFamily>
 */
class MemberFamilyFactory extends Factory
{
    protected $model = MemberFamily::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_profile_id' => MemberProfile::factory(),
            'name' => fake()->name(),
            'relationship' => fake()->randomElement(config('member.relationships')),
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-1 year')->format('Y-m-d'),
        ];
    }
}
