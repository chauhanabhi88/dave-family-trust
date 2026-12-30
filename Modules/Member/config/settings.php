<?php

/*
 * The "Member directory" settings tab. Stored in the `member` settings row.
 */
return [
    'member::settings.group' => [
        'directory_requires_login' => [
            'label' => 'member::settings.directory_requires_login.label',
            'type' => 'select',
            'options' => getStatusOption(),
            'storage' => 'db',
            'comment' => 'member::settings.directory_requires_login.comment',
        ],
        'directory_per_page' => [
            'label' => 'member::settings.directory_per_page.label',
            'type' => 'number',
            'storage' => 'db',
            'min' => 4,
            'max' => 60,
        ],
        'default_avatar' => [
            'label' => 'member::settings.default_avatar.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp',
            'help' => 'member::settings.default_avatar.comment',
        ],
        'max_family_members' => [
            'label' => 'member::settings.max_family_members.label',
            'type' => 'number',
            'storage' => 'db',
            'min' => 1,
            'max' => 50,
        ],
        'notify_admin_email' => [
            'label' => 'member::settings.notify_admin_email.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'member::settings.notify_admin_email.comment',
        ],
        'force_password_change' => [
            'label' => 'member::settings.force_password_change.label',
            'type' => 'select',
            'options' => getStatusOption(),
            'storage' => 'db',
            'comment' => 'member::settings.force_password_change.comment',
        ],
    ],
];
