<?php

use Illuminate\Support\Facades\Storage;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

beforeEach(function () {
    Storage::fake('public');
    actingAsAdmin();
});

it('sets the cover and falls back to the first photo when the cover is deleted', function () {
    $album = GalleryAlbum::factory()->create();
    $first = GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 1]);
    $second = GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 2]);

    expect($album->coverPhoto()->id)->toBe($first->id);

    $this->postJson(route('admin.gallery_photo.cover', $second->id))->assertOk();
    expect($album->fresh()->cover_photo_id)->toBe($second->id)->and($album->fresh()->coverPhoto()->id)->toBe($second->id);

    $this->deleteJson(route('admin.gallery_photo.delete', $second->id))->assertOk();
    expect($album->fresh()->cover_photo_id)->toBeNull()->and($album->fresh()->coverPhoto()->id)->toBe($first->id);
});

it('has no cover without photos', function () {
    expect(GalleryAlbum::factory()->create()->coverPhoto())->toBeNull();
});
