<?php

return [
    'member::member.titles.module' => [
        'admin.member.index' => 'member::member.permissions.list',
        'admin.member.filters' => 'member::member.permissions.filters',
        'admin.member.view' => 'member::member.permissions.view',
        'admin.member.create' => 'member::member.permissions.create',
        'admin.member.edit' => 'member::member.permissions.edit',
        'admin.member.delete' => 'member::member.permissions.delete',
        'admin.member.mass_delete' => 'member::member.permissions.mass_delete',
        'admin.member.export' => 'member::member.permissions.export',
        'admin.member.import' => 'member::member.permissions.import',
    ],
    'member::member_change.titles.module' => [
        'admin.member_change.index' => 'member::member_change.permissions.list',
        'admin.member_change.filters' => 'member::member_change.permissions.filters',
        'admin.member_change.review' => 'member::member_change.permissions.review',
        'admin.member_change.approve' => 'member::member_change.permissions.approve',
    ],
];
