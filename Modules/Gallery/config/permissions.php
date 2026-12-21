<?php

return [
    'gallery::gallery_album.titles.module' => [
        'admin.gallery_album.index' => 'gallery::gallery_album.permissions.list',
        'admin.gallery_album.filters' => 'gallery::gallery_album.permissions.filters',
        'admin.gallery_album.create' => 'gallery::gallery_album.permissions.create',
        'admin.gallery_album.edit' => 'gallery::gallery_album.permissions.edit',
        'admin.gallery_album.delete' => 'gallery::gallery_album.permissions.delete',
        'admin.gallery_album.mass_delete' => 'gallery::gallery_album.permissions.mass_delete',
    ],
    'gallery::gallery_photo.titles.module' => [
        'admin.gallery_photo.index' => 'gallery::gallery_photo.permissions.list',
        'admin.gallery_photo.create' => 'gallery::gallery_photo.permissions.create',
        'admin.gallery_photo.edit' => 'gallery::gallery_photo.permissions.edit',
        'admin.gallery_photo.delete' => 'gallery::gallery_photo.permissions.delete',
    ],
];
