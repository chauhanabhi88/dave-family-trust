<?php

/*
 * The "PWA" tab of the Settings screen. Labels live in resources/lang/en/settings.php.
 */
$yesNo = [
    config('core.yes') => trans('core::core.options.yesno.yes'),
    config('core.no') => trans('core::core.options.yesno.no'),
];

return [
    'laravelpwa::settings.groups.app' => [
        'pwa_enabled' => [
            'label' => 'laravelpwa::settings.fields.pwa_enabled.label',
            'type' => 'select',
            'options' => $yesNo,
            'storage' => 'db',
            'default' => config('core.no'),
        ],
        'app_name' => [
            'label' => 'laravelpwa::settings.fields.app_name.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'laravelpwa::settings.fields.app_name.comment',
        ],
        'short_name' => [
            'label' => 'laravelpwa::settings.fields.short_name.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'laravelpwa::settings.fields.short_name.comment',
            'default' => 'Parivar Trust',
        ],
        'description' => [
            'label' => 'laravelpwa::settings.fields.description.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'laravelpwa::settings.fields.description.comment',
        ],
        'show_install_prompt' => [
            'label' => 'laravelpwa::settings.fields.show_install_prompt.label',
            'type' => 'select',
            'options' => $yesNo,
            'storage' => 'db',
            'default' => config('core.yes'),
        ],
    ],
    'laravelpwa::settings.groups.appearance' => [
        'theme_color' => [
            'label' => 'laravelpwa::settings.fields.theme_color.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'laravelpwa::settings.fields.theme_color.comment',
            'default' => '#0F2A44',
        ],
        'background_color' => [
            'label' => 'laravelpwa::settings.fields.background_color.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'laravelpwa::settings.fields.background_color.comment',
            'default' => '#FFFFFF',
        ],
        'app_icon' => [
            'label' => 'laravelpwa::settings.fields.app_icon.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'png',
            'max_kb' => 2048,
            'rules' => ['dimensions:min_width=512,min_height=512,ratio=1/1'],
            'dimensions_message' => 'laravelpwa::settings.fields.app_icon.invalid',
            'help' => 'laravelpwa::settings.fields.app_icon.help',
        ],
        'offline_message' => [
            'label' => 'laravelpwa::settings.fields.offline_message.label',
            'type' => 'textarea',
            'storage' => 'db',
            'default' => 'You are offline. Pages you opened recently are still available.',
        ],
    ],
];
