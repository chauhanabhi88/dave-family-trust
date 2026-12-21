<?php

return [
    'titles' => [
        'module' => 'Committees',
        'head' => 'Committees',
        'create' => 'Add committee',
        'edit' => 'Edit committee',
        'sort' => 'Reorder committees',
    ],
    'labels' => [
        'id' => 'ID',
        'status' => 'Status',
        'sort_order' => 'Sort order',
        'updated_at' => 'Updated',
        'created_at' => 'Created',
        'name' => 'Name',
        'slug' => 'URL slug',
        'description' => 'Description',
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
        'member_count' => 'Members',
        'members' => 'Members',
    ],
    'help' => [
        'slug' => 'The page address: /management/committees/your-slug. Letters, numbers and dashes. Changing it breaks existing links.',
    ],
    'permissions' => [
        'list' => 'Committees: list',
        'filters' => 'Committees: filter the list',
        'create' => 'Committees: create',
        'edit' => 'Committees: edit, reorder and change status',
        'delete' => 'Committees: delete',
        'mass_delete' => 'Committees: delete several',
    ],
    'messages' => [
        'created_success' => 'Committee created.',
        'updated_success' => 'Committee updated.',
        'deleted_success' => 'Committee deleted.',
        'sorted_success' => 'Order saved.',
        'slug_taken' => 'This URL slug is already used, possibly by a deleted committee. Choose another one.',
    ],
];
