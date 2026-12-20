<?php

namespace Modules\Website\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Website\Repositories\StudentAchievementRepository;

class StudentCornerController extends Controller
{
    public function __construct(private StudentAchievementRepository $achievements) {}

    /**
     * The public Student Corner: published, consented achievements, newest first, filtered by
     * category chips and a year select.
     */
    public function index(Request $request)
    {
        $categories = array_keys(config('website.achievement_categories'));
        $category = in_array((int) $request->query('category'), $categories, true) ? (int) $request->query('category') : null;

        $years = $this->achievements->yearsWithEntries();
        $year = in_array((int) $request->query('year'), $years, true) ? (int) $request->query('year') : null;

        return view('website::frontend.student-corner', [
            'achievements' => $this->achievements->paginatePublic((int) config('website.student_corner_per_page'), $category, $year),
            'category' => $category,
            'year' => $year,
            'years' => $years,
            'categories' => config('website.achievement_categories'),
        ]);
    }
}
