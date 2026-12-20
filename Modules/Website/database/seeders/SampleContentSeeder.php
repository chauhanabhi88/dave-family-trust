<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\Advertisement;
use Modules\Website\Models\StudentAchievement;

/**
 * Two sample advertisements and four sample achievements with generated placeholder photos, for
 * local and staging only. It does nothing in production.
 */
class SampleContentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            return;
        }

        $today = now(config('website.timezone'))->startOfDay();

        $ads = [
            ['Sample advertisement one', 'Sample Traders', $today->copy()->subDays(5), $today->copy()->addDays(25)],
            ['Sample advertisement two', 'Sample Sweets', $today->copy()->subDay(), $today->copy()->addMonth()],
        ];

        foreach ($ads as $position => [$title, $advertiser, $start, $end]) {
            $image = $this->placeholder('website/advertisements/sample-ad-'.($position + 1).'.png', 1000, 1200, $title);
            $thumb = $this->placeholder('website/advertisements/thumbnails/sample-ad-'.($position + 1).'.png', 500, 600, $title);

            Advertisement::updateOrCreate(['title' => $title], [
                'advertiser_name' => $advertiser, 'image' => $image, 'image_thumb' => $thumb,
                'start_date' => $start, 'end_date' => $end, 'sort_order' => $position + 1, 'status' => config('core.enabled'),
            ]);
        }

        $students = [
            ['Riya Patel', '98.4% in Class 10 (GSEB)', 1, '1st rank in Amran', 'Class 10'],
            ['Dev Shah', 'Gold medal, state chess championship', 2, 'Gold medal', 'Class 8'],
            ['Meera Joshi', 'Best performer, annual cultural fest', 3, null, 'B.A. 2nd year'],
            ['Karan Mehta', 'Merit scholarship, engineering entrance', 5, '₹5,000 scholarship', 'B.E. Computer'],
        ];

        foreach ($students as $position => [$name, $achievement, $category, $award, $class]) {
            $photo = $this->placeholder('website/student-corner/sample/'.($position + 1).'.png', 1000, 1200, $name);
            $thumb = $this->placeholder('website/student-corner/sample/thumbnails/'.($position + 1).'.png', 500, 600, $name);

            StudentAchievement::updateOrCreate(['student_name' => $name, 'achievement' => $achievement], [
                'photo' => $photo, 'photo_thumb' => $thumb, 'category' => $category, 'award' => $award, 'class_or_course' => $class,
                'institution' => 'Sample School', 'achievement_date' => $today->copy()->subMonths($position + 1),
                'guardian_consent' => config('core.yes'), 'consent_recorded_at' => now(),
                'show_on_home' => config('core.yes'), 'sort_order' => $position + 1, 'status' => config('core.enabled'),
            ]);
        }
    }

    /**
     * Draw a flat grey PNG with a caption and store it on the public disk. Returns its path.
     */
    protected function placeholder(string $path, int $width, int $height, string $caption): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 226, 232, 240));
        imagestring($image, 5, 20, 20, preg_replace('/[^\x20-\x7E]/', '', $caption), imagecolorallocate($image, 15, 42, 68));

        ob_start();
        imagepng($image);
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }
}
