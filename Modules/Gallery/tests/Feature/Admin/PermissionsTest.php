<?php

use Modules\Gallery\Database\Seeders\GalleryMenuSeeder;
use Modules\Menu\Models\Menu;

dataset('gallery routes', function () {
    $albums = [
        'index' => 'get', 'filters' => 'post', 'create' => 'get', 'store' => 'post', 'edit' => 'get', 'update' => 'put',
        'update_status' => 'post', 'delete' => 'delete', 'mass_delete' => 'delete', 'sort' => 'get', 'sort.save' => 'post',
    ];
    foreach ($albums as $action => $method) {
        yield "album.$action" => [$method, "admin.gallery_album.$action"];
    }

    $photos = ['index' => 'get', 'upload' => 'post', 'caption' => 'post', 'cover' => 'post', 'sort' => 'post', 'delete' => 'delete', 'mass_delete' => 'delete'];
    foreach ($photos as $action => $method) {
        yield "photo.$action" => [$method, "admin.gallery_photo.$action"];
    }
});

it('forbids every route without its permission', function (string $method, string $route) {
    actingAsAdmin(['admin.dashboard.index']);
    $needsId = preg_match('/(gallery_album\.(edit|update|delete)|gallery_photo\.[a-z_]+)$/', $route) === 1;

    $this->{$method}(route($route, $needsId ? [1] : []))->assertForbidden();
})->with('gallery routes');

it('seeds one Gallery menu group and grants the admin roles its permissions once', function () {
    $master = actingAsAdmin(['admin.dashboard.index']);
    $master->role->update(['slug' => 'admin']);

    $this->seed(GalleryMenuSeeder::class);
    $this->seed(GalleryMenuSeeder::class);

    $granted = json_decode($master->role->fresh()->permissions, true);
    $group = Menu::where('label', 'Gallery')->where('parent_id', 0)->get();

    expect($group)->toHaveCount(1)
        ->and(Menu::where('parent_id', $group->first()->id)->pluck('link')->all())->toBe(['admin.gallery_album.index', 'admin.gallery_album.create'])
        ->and($granted)->toContain('admin.gallery_album.index', 'admin.gallery_photo.create', 'admin.gallery_photo.delete')
        ->and(count($granted))->toBe(count(array_unique($granted)));
});
