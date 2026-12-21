<?php

return [
    'titles' => [
        'module' => 'Committee Members',
        'head' => 'Committee Members',
        'create' => 'Add committee member',
        'edit' => 'Edit committee member',
        'sort' => 'Reorder committee members',
    ],
    'labels' => [
        'id' => 'ID',
        'status' => 'Status',
        'sort_order' => 'Sort order',
        'updated_at' => 'Updated',
        'created_at' => 'Created',
        'photo' => 'Photo',
        'name' => 'Name',
        'role' => 'Role',
        'committee' => 'Committee',
        'committee_id' => 'Committee',
        'mobile' => 'Mobile',
    ],
    'help' => [
        'role' => 'e.g. Convener or Member',
        'sort' => 'Members are ordered within their committee.',
    ],
    'permissions' => [
        'list' => 'Committee Members: list',
        'filters' => 'Committee Members: filter the list',
        'create' => 'Committee Members: create',
        'edit' => 'Committee Members: edit, reorder and change status',
        'delete' => 'Committee Members: delete',
        'mass_delete' => 'Committee Members: delete several',
    ],
    'messages' => [
        'created_success' => 'Committee member created.',
        'updated_success' => 'Committee member updated.',
        'deleted_success' => 'Committee member deleted.',
        'sorted_success' => 'Order saved.',
    ],
];
