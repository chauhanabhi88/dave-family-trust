<?php

return [
    'titles' => [
        'module' => 'Gallery Photos',
        'head' => 'Photos',
    ],

    'permissions' => [
        'list' => 'View',
        'create' => 'Upload',
        'edit' => 'Caption, cover and order',
        'delete' => 'Delete',
    ],

    'labels' => [
        'photo' => 'Photo',
        'caption' => 'Caption',
        'cover' => 'Album cover',
        'set_cover' => 'Set as cover',
        'select' => 'Select photo',
        'select_all' => 'Select all',
        'delete' => 'Delete photo',
        'delete_selected' => 'Delete selected',
        'back' => 'Back to albums',
        'view' => 'View on website',
    ],

    'upload' => [
        'drop' => 'Drag photos here, or choose files',
        'choose' => 'Choose photos',
        'help' => 'JPG, PNG or WebP, up to :size MB each. You can select many at once.',
        'server_limit' => 'This server currently accepts files up to :size MB only. Ask your host to raise upload_max_filesize and post_max_size to 12M.',
        'done' => 'Uploaded :done of :total',
        'failed' => ':failed failed',
        'wrong_type' => 'Not a JPG, PNG or WebP file.',
        'too_large' => 'Larger than the :size MB limit.',
        'network' => 'Upload failed. Check the connection and try again.',
        'session' => 'Your session has ended. Reload the page and sign in again.',
    ],

    'messages' => [
        'hint' => 'Drag photos to change their order. The star marks the album cover.',
        'empty' => 'No photos yet.',
        'confirm_delete' => 'Delete this photo? This cannot be undone.',
        'confirm_delete_selected' => 'Delete the selected photos? This cannot be undone.',
        'none_selected' => 'Select at least one photo first.',
        'caption_saved' => 'Caption saved.',
        'cover_saved' => 'Cover updated.',
        'order_saved' => 'Order saved.',
        'deleted' => 'Deleted.',
        'not_in_album' => 'Those photos do not all belong to this album. Reload the page.',
        'unreadable' => 'This file could not be read as an image.',
        'action_failed' => 'That did not save. Reload the page and try again.',
    ],
];
