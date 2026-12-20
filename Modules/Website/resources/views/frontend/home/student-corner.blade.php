@if (($studentAchievements ?? collect())->isNotEmpty())
    <x-theme::frontend.story-strip :heading="($homeSettings['student_corner_heading'] ?? '') ?: trans('website::website.public.student_corner_title')" label="Student Corner achievers">
        @foreach ($studentAchievements as $achievement)
            <x-theme::frontend.story-card
                :image="$achievement->photo_url" :thumb="$achievement->thumb_url" :alt="$achievement->student_name"
                :eyebrow="$achievement->category_label" :title="$achievement->student_name"
                :text="collect([$achievement->achievement, $achievement->award, $achievement->parent_name ? 'Child of '.$achievement->parent_name : null])->filter()->implode(' · ')"
                :meta="collect([$achievement->class_or_course, $achievement->institution, $achievement->achievement_date?->format('M Y')])->filter()->implode(' · ')" />
        @endforeach
        @if (Route::has('website.student_corner'))
            <x-slot:footer>
                <a href="{{ route('website.student_corner') }}" class="inline-block rounded-md border border-border-strong px-6 py-3 font-bold text-primary hover:bg-primary-soft">{{ trans('website::website.public.view_all_achievers') }}</a>
            </x-slot:footer>
        @endif
    </x-theme::frontend.story-strip>
@endif
