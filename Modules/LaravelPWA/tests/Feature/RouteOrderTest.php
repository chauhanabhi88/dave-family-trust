<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

it('resolves the app addresses ahead of the CMS page catch-all', function (string $path, string $name) {
    expect(Route::getRoutes()->match(Request::create($path))->getName())->toBe($name);
})->with([
    ['/manifest.json', 'manifest'],
    ['/serviceworker.js', 'pwa.serviceworker'],
    ['/offline', 'offline'],
    ['/pwa/icon-192.png', 'pwa.icon'],
    ['/some-cms-page', 'page'],
]);

it('registers the CMS page route after the app routes', function () {
    $names = collect(Route::getRoutes()->getRoutes())->map->getName()->values();
    $page = $names->search('page');

    foreach (['manifest', 'pwa.serviceworker', 'offline', 'pwa.icon'] as $name) {
        expect($names->search($name))->toBeLessThan($page);
    }
});
