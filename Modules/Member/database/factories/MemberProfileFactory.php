<?php

namespace Modules\Member\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

/**
 * An approved profile by default.
 *
 * @extends Factory<MemberProfile>
 */
class MemberProfileFactory extends Factory
{
    protected $model = MemberProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'slug' => fake()->unique()->slug(3),
            'gender' => 1,
            'city' => fake()->city(),
            'country_code' => 'IN',
            'approval_status' => config('member.approval_status.approved'),
            'approved_at' => now(),
        ];
    }

    public function pendingRegistration(): static
    {
        return $this->state(fn () => [
            'approval_status' => config('member.approval_status.pending'),
            'approved_at' => null,
            'customer_id' => Customer::factory()->newSignup(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'approval_status' => config('member.approval_status.rejected'),
            'approved_at' => null,
            'customer_id' => Customer::factory()->disabled(),
        ]);
    }

    public function withFamily(int $count = 1): static
    {
        return $this->has(MemberFamily::factory()->count($count), 'family');
    }
}
