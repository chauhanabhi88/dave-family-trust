<?php

return [
    'titles' => [
        'module' => 'Advertisements',
        'head' => 'Advertisements',
        'create' => 'Add advertisement',
        'edit' => 'Edit advertisement',
        'sort' => 'Reorder advertisements',
    ],
    'labels' => [
        'id' => 'ID',
        'status' => 'Status',
        'sort_order' => 'Sort order',
        'updated_at' => 'Updated',
        'created_at' => 'Created',
        'image' => 'Image',
        'title' => 'Title',
        'advertiser_name' => 'Advertiser name',
        'link_url' => 'Link',
        'start_date' => 'Start date',
        'end_date' => 'End date',
        'live_state' => 'Running',
    ],
    'states' => [
        'live' => 'Live',
        'scheduled' => 'Scheduled',
        'expired' => 'Expired',
    ],
    'help' => [
        'image' => 'Portrait 1000×1200 (5:6) fills the tile. Other shapes are shown whole on a light background, never cropped. JPG, PNG or WebP, max 3 MB.',
        'title' => 'Also used as the image description for screen readers.',
        'dates' => 'The ad shows from the start date to the end date inclusive, then hides itself.',
        'link_url' => 'Optional. Opens in a new tab.',
    ],
    'permissions' => [
        'list' => 'Advertisements: list',
        'filters' => 'Advertisements: filter the list',
        'create' => 'Advertisements: create',
        'edit' => 'Advertisements: edit, reorder and change status',
        'delete' => 'Advertisements: delete',
        'mass_delete' => 'Advertisements: delete several',
    ],
    'messages' => [
        'created_success' => 'Advertisement created.',
        'updated_success' => 'Advertisement updated.',
        'deleted_success' => 'Advertisement deleted.',
        'sorted_success' => 'Order saved.',
    ],
];
