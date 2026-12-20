<?php

namespace Modules\Website\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Website\Models\StudentAchievement;

/**
 * @extends Factory<StudentAchievement>
 */
class StudentAchievementFactory extends Factory
{
    protected $model = StudentAchievement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_name' => fake()->name(),
            'photo' => 'website/student-corner/'.date('Y').'/'.fake()->uuid().'.jpg',
            'photo_thumb' => null,
            'category' => 1,
            'achievement' => fake()->sentence(4),
            'award' => null,
            'class_or_course' => 'Std 10',
            'institution' => fake()->company(),
            'parent_name' => fake()->name(),
            'achievement_date' => now()->subMonth()->toDateString(),
            'guardian_consent' => config('core.yes'),
            'consent_recorded_at' => now(),
            'show_on_home' => config('core.yes'),
            'sort_order' => 0,
            'status' => config('core.enabled'),
        ];
    }

    public function withoutConsent(): static
    {
        return $this->state([
            'guardian_consent' => config('core.no'),
            'consent_recorded_at' => null,
            'status' => config('core.disabled'),
        ]);
    }

    public function hidden(): static
    {
        return $this->state(['status' => config('core.disabled')]);
    }
}
