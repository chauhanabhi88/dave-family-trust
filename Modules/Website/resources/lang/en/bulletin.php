<?php

return [
    'titles' => [
        'module' => 'Bulletins & circulars',
        'head' => 'Bulletins & circulars',
        'create' => 'Add bulletin',
        'edit' => 'Edit bulletin',
        'sort' => 'Reorder bulletins & circulars',
    ],
    'labels' => [
        'id' => 'ID',
        'status' => 'Status',
        'sort_order' => 'Sort order',
        'updated_at' => 'Updated',
        'created_at' => 'Created',
        'title' => 'Title',
        'type' => 'Type',
        'subtitle' => 'Subtitle',
        'file' => 'PDF file',
        'file_size' => 'File size',
        'publish_date' => 'Publish date',
        'show_on_home' => 'Show on home',
    ],
    'types' => [
        'bulletin' => 'Bulletin',
        'circular' => 'Circular',
        'website_guide' => 'Website guide',
        'other' => 'Other',
    ],
    'help' => [
        'file' => 'PDF only. Replacing the file deletes the old one.',
    ],
    'permissions' => [
        'list' => 'Bulletins & circulars: list',
        'filters' => 'Bulletins & circulars: filter the list',
        'create' => 'Bulletins & circulars: create',
        'edit' => 'Bulletins & circulars: edit, reorder and change status',
        'delete' => 'Bulletins & circulars: delete',
        'mass_delete' => 'Bulletins & circulars: delete several',
    ],
    'messages' => [
        'created_success' => 'Bulletin created.',
        'updated_success' => 'Bulletin updated.',
        'deleted_success' => 'Bulletin deleted.',
        'sorted_success' => 'Order saved.',
        'file_too_large' => 'The PDF is too large. The limit is :max MB.',
        'file_not_pdf' => 'The file must be a PDF.',
    ],
];
