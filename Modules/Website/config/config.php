<?php

return [
    'name' => 'Website',
    'lang_path' => 'website::website.labels',

    /*
     * One block per admin entity. `name` is the entity name used by the grid filter session
     * and the repository cache (`flushCacheFor`), `lang_path` the labels the grid reads its
     * column headings from.
     */
    'important_date' => [
        'name' => 'ImportantDate',
        'lang_path' => 'website::important_date.labels',
    ],
    'bulletin' => [
        'name' => 'Bulletin',
        'lang_path' => 'website::bulletin.labels',
    ],
    'travel_distance' => [
        'name' => 'TravelDistance',
        'lang_path' => 'website::travel_distance.labels',
    ],
    'advertisement' => [
        'name' => 'Advertisement',
        'lang_path' => 'website::advertisement.labels',
    ],
    'student_corner' => [
        'name' => 'StudentAchievement',
        'lang_path' => 'website::student_corner.labels',
    ],

    'status' => [
        'enable' => 1,
        'disable' => 2,
    ],

    /** Dates that "expire" (advertisements) are compared against today in this zone. */
    'timezone' => 'Asia/Kolkata',

    /** bulletin.type => lang key under website::bulletin.types */
    'bulletin_types' => [
        1 => 'bulletin',
        2 => 'circular',
        3 => 'website_guide',
        4 => 'other',
    ],

    /** student_achievement.category => lang key under website::student_corner.categories */
    'achievement_categories' => [
        1 => 'academic',
        2 => 'sports',
        3 => 'arts',
        4 => 'competition',
        5 => 'award',
        6 => 'other',
    ],

    /** Section keys the `home_section_order` setting may contain, in the default order. */
    'home_sections' => [
        'hero',
        'important_dates',
        'student_corner',
        'donors',
        'advertisements',
        'bulletins_suggestion',
    ],

    /** Public image sizes (width x height) for the story-strip tiles. */
    'images' => [
        'advertisement' => ['max_width' => 1000, 'max_height' => 1200, 'thumb_width' => 500],
        'student' => ['width' => 1000, 'height' => 1200, 'thumb_width' => 500, 'thumb_height' => 600],
    ],

    'pdf_max_kb_default' => 10240,
    'online_window_minutes_default' => 5,
    'student_corner_per_page' => 12,
];
