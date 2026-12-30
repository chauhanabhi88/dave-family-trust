<?php

return [
    'group' => 'Member Directory',
    'directory_requires_login' => [
        'label' => 'Require login to see the member directory',
        'comment' => 'Profiles include business phone numbers and addresses.',
    ],
    'directory_per_page' => ['label' => 'Members per page'],
    'default_avatar' => [
        'label' => 'Default member picture',
        'comment' => 'Shown when a member has no photo.',
    ],
    'max_family_members' => ['label' => 'Maximum family members per member'],
    'notify_admin_email' => [
        'label' => 'Approval notification email',
        'comment' => 'Told when a member submits changes. Blank uses the mail recipient address.',
    ],
    'force_password_change' => [
        'label' => 'Force members to change their password at next login',
        'comment' => 'When on, members given a password by the Trust (imported or admin-added) must set a new one before using their account. Use the member:force-password-change command to require it again later.',
    ],
];
