<?php

use Illuminate\Support\Facades\Route;
use Modules\Website\Http\Middleware\SecurityHeaders;

/*
|--------------------------------------------------------------------------
| PWA routes
|--------------------------------------------------------------------------
|
| These are fetched by the browser itself and the service worker. They run without the `web`
| group: no session, no cookie, and the offline page still answers when the database is down.
|
*/

Route::get('manifest.json', [
    'as' => 'manifest',
    'uses' => 'IndexController@manifestJson',
]);

Route::get('serviceworker.js', [
    'as' => 'pwa.serviceworker',
    'uses' => 'IndexController@serviceWorker',
]);

Route::get('pwa/icon-{size}.png', [
    'as' => 'pwa.icon',
    'uses' => 'IndexController@icon',
])->where('size', '192|512|maskable-512|180');

Route::get('offline', [
    'as' => 'offline',
    'uses' => 'IndexController@offline',
    'middleware' => class_exists(SecurityHeaders::class) ? [SecurityHeaders::class] : [],
]);
