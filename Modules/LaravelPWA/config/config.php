<?php

/*
 * Fallbacks only. The values the Trust can change live in the `laravelpwa` settings row
 * (Settings -> PWA). Read them through Modules\LaravelPWA\Support\PwaSettings.
 */
return [
    'name' => 'LaravelPWA',

    // Part of the service worker version: bump it to make installed apps fetch a new worker.
    'version' => '2.0.0',

    'app_name' => env('APP_NAME', 'Parivar Trust'),
    'short_name' => 'Parivar Trust',
    'theme_color' => '#0F2A44',
    'background_color' => '#FFFFFF',
    'offline_message' => 'You are offline. Pages you opened recently are still available.',
];
