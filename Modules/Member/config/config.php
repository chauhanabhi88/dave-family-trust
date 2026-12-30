<?php

return [
    'name' => 'Member',

    /* `name` is the grid filter session / cache entity, `lang_path` the grid column labels. */
    'member_profile' => [
        'name' => 'MemberProfile',
        'lang_path' => 'member::member.labels',
    ],
    'member_change' => [
        'name' => 'MemberChangeRequest',
        'lang_path' => 'member::member_change.labels',
    ],

    'genders' => [1 => 'male', 2 => 'female', 3 => 'other'],

    'marital_statuses' => [1 => 'unmarried', 2 => 'married', 3 => 'widowed', 4 => 'divorced'],

    'relationships' => [
        'father', 'mother', 'wife', 'husband', 'son', 'daughter', 'brother', 'sister', 'grandfather',
        'grandmother', 'grandson', 'granddaughter', 'daughter_in_law', 'son_in_law', 'other',
    ],

    'approval_status' => ['incomplete' => 1, 'pending' => 2, 'approved' => 3, 'rejected' => 4],

    'change_request' => [
        'type' => ['registration' => 1, 'update' => 2],
        'status' => ['pending' => 1, 'approved' => 2, 'rejected' => 3, 'superseded' => 4],
    ],

    /* Activity log action codes (activity_log.action). */
    'activity' => ['approved' => 1, 'rejected' => 2, 'edited' => 3, 'deleted' => 4, 'imported' => 5],

    'photo' => ['size' => 600, 'thumb' => 200, 'max_kb' => 2048, 'min_dimension' => 200],
    'family_photo' => ['size' => 400, 'thumb' => 120],

    /* Used when the `member` settings row has no value. */
    'defaults' => [
        'directory_requires_login' => 2,
        'directory_per_page' => 12,
        'max_family_members' => 20,
        // 1 = members flagged "must change password" are forced to set a new one at next login.
        'force_password_change' => 2,
    ],

    /* Domain of the placeholder address given to imported members who have none. */
    'placeholder_email_suffix' => '.invalid',

    'import_max_errors' => 500,

    /*
     * Optional shared password for imported members and admin-added members without one.
     * Leave MEMBER_DEFAULT_PASSWORD unset (the default): every such member then gets a unique
     * random password and reaches their account through a set-password link or "forgot password".
     * Never commit a value here — a shared, known password means one leak unlocks every account.
     */
    'default_password' => env('MEMBER_DEFAULT_PASSWORD'),
];
