<?php

return [
    'tab' => 'PWA',
    'groups' => [
        'app' => 'Installable app (PWA)',
        'appearance' => 'Icon, colours and offline page',
    ],
    'fields' => [
        'pwa_enabled' => [
            'label' => 'Enable the installable app',
        ],
        'app_name' => [
            'label' => 'App name',
            'comment' => 'Leave empty to use the site name.',
        ],
        'short_name' => [
            'label' => 'Short name',
            'comment' => 'Shown under the icon on the home screen. About 12 characters fit before it is cut off.',
        ],
        'description' => [
            'label' => 'Description',
            'comment' => 'Leave empty to use the site description.',
        ],
        'show_install_prompt' => [
            'label' => 'Show the "Install app" button',
        ],
        'theme_color' => [
            'label' => 'Theme colour',
            'comment' => 'A colour code such as #0F2A44.',
        ],
        'background_color' => [
            'label' => 'Background colour',
            'comment' => 'Shown while the app is opening. A colour code such as #FFFFFF.',
        ],
        'app_icon' => [
            'label' => 'App icon',
            'help' => 'Upload a square PNG (at least 512×512) with some empty space around the logo. Changes reach installed apps the next time they are opened online.',
            'invalid' => 'The app icon must be a square PNG of at least 512×512 pixels.',
        ],
        'offline_message' => [
            'label' => 'Offline message',
        ],
    ],
];
