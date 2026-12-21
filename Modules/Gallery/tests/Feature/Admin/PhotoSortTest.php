<?php

use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

beforeEach(function () {
    actingAsAdmin();
});

it('saves a dragged order', function () {
    $album = GalleryAlbum::factory()->create();
    [$a, $b, $c] = GalleryPhoto::factory()->count(3)->create(['album_id' => $album->id])->all();

    $this->postJson(route('admin.gallery_photo.sort', $album->id), ['ids' => [$c->id, $a->id, $b->id]])->assertOk();

    expect($album->photos()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});

it('rejects ids of another album without changing anything', function () {
    $album = GalleryAlbum::factory()->create();
    $mine = GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 5]);
    $other = GalleryPhoto::factory()->create(['sort_order' => 9]);

    $this->postJson(route('admin.gallery_photo.sort', $album->id), ['ids' => [$other->id, $mine->id]])->assertUnprocessable();

    expect($mine->fresh()->sort_order)->toBe(5)->and($other->fresh()->sort_order)->toBe(9);
});
