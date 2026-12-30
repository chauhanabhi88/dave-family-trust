<?php

namespace Modules\Member\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;

/**
 * A pending profile update by default.
 *
 * @extends Factory<MemberChangeRequest>
 */
class MemberChangeRequestFactory extends Factory
{
    protected $model = MemberChangeRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_profile_id' => MemberProfile::factory(),
            'type' => config('member.change_request.type.update'),
            'payload' => ['profile' => ['occupation' => 'Teacher']],
            'changed_fields' => ['occupation'],
            'status' => config('member.change_request.status.pending'),
            'submitted_at' => now(),
        ];
    }

    public function registration(): static
    {
        return $this->state(fn () => [
            'type' => config('member.change_request.type.registration'),
            'member_profile_id' => MemberProfile::factory()->pendingRegistration(),
        ]);
    }

    public function update(): static
    {
        return $this->state(fn () => ['type' => config('member.change_request.type.update')]);
    }
}
