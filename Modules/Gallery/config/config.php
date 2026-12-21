<?php

return [
    'name' => 'Gallery',

    'gallery_album' => [
        'name' => 'GalleryAlbum',
        'lang_path' => 'gallery::gallery_album.labels',
    ],

    'gallery_photo' => [
        'name' => 'GalleryPhoto',
        'lang_path' => 'gallery::gallery_photo.labels',
    ],

    // Stored photo (long edge) and square thumbnail, in pixels; upload limit in KB.
    'photo' => [
        'max' => 1920,
        'thumb' => 600,
        'quality' => 80,
        'max_kb' => 10240,
        // Larger sources would not fit in memory while being resized.
        'max_dimension' => 10000,
    ],
];
