<?php

return [
    'titles' => [
        'module' => 'Gallery Albums',
        'head' => 'Albums',
        'create' => 'Add Album',
        'edit' => 'Edit Album',
        'sort' => 'Reorder Albums',
    ],

    'permissions' => [
        'list' => 'List',
        'filters' => 'Filter',
        'create' => 'Create',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'mass_delete' => 'Delete selected',
    ],

    'labels' => [
        'id' => 'ID',
        'cover' => 'Cover',
        'title' => 'Title',
        'slug' => 'Web address',
        'description' => 'Description',
        'album_date' => 'Album date',
        'meta_description' => 'Meta description',
        'photo_count' => 'Photos',
        'sort_order' => 'Sort order',
        'status' => 'Status',
        'updated_at' => 'Updated',
        'photos' => 'Manage photos',
    ],

    'help' => [
        'slug' => 'The album appears at /gallery/your-web-address. Changing it later breaks links people have shared.',
    ],

    'messages' => [
        'created_success' => 'Album created.',
        'updated_success' => 'Album updated.',
        'deleted_success' => 'Album deleted.',
        'sorted_success' => 'Order saved.',
        'slug_taken' => 'Another album already uses this web address.',
    ],
];
