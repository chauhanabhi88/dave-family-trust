<?php

/*
|--------------------------------------------------------------------------
| Trust roles: what each seeded role may do
|--------------------------------------------------------------------------
|
| Read by TrustRolesSeeder. A key ending in ".*" means every permission with that prefix that an
| enabled module lists in its config/permissions.php; anything else is one exact permission.
| The seeder only ever adds keys, so the Trust's own changes in the role editor are kept.
|
| System screens (modules, menu, cron, languages, columns, attributes, directory) are left to the
| master admin and appear in neither list.
|
*/

return [

    'admin' => [
        'name' => 'Trust Admin',
        'permissions' => [
            'admin.dashboard.*',
            'admin.banner.*',
            'admin.block.index', 'admin.block.edit',
            'admin.website.welcome',
            'admin.important_date.*',
            'admin.bulletin.*',
            'admin.travel_distance.*',
            'admin.student_corner.*',
            'admin.advertisement.*',
            'admin.past_chairman.*',
            'admin.trustee.*',
            'admin.committee.*',
            'admin.committee_member.*',
            'admin.gallery_album.*',
            'admin.gallery_photo.*',
            'admin.page.*',
            'admin.member.*',
            'admin.member_change.*',
            'admin.donation.*',
            'admin.donor_story.*',
            'admin.contact.*',
            'admin.suggestion.*',
            'admin.settings.*',
            'admin.mail.*',
            'admin.user.*',
            'admin.deleted_user.*',
            'admin.role.*',
        ],
    ],

    // Content only: no members, money, advertisements, settings or accounts.
    'committee_editor' => [
        'name' => 'Committee Editor',
        'permissions' => [
            'admin.dashboard.index',
            // Everyone needs to be able to change their own password.
            'admin.user.editProfile', 'admin.user.updateProfile',
            'admin.banner.*',
            'admin.block.index', 'admin.block.edit',
            'admin.website.welcome',
            'admin.important_date.*',
            'admin.bulletin.*',
            'admin.travel_distance.*',
            'admin.student_corner.*',
            'admin.past_chairman.*',
            'admin.trustee.*',
            'admin.committee.*',
            'admin.committee_member.*',
            'admin.gallery_album.*',
            'admin.gallery_photo.*',
            'admin.page.index', 'admin.page.filters', 'admin.page.edit',
            'admin.contact.index', 'admin.contact.filters', 'admin.contact.view',
            'admin.suggestion.index', 'admin.suggestion.filters', 'admin.suggestion.view',
        ],
    ],

];
