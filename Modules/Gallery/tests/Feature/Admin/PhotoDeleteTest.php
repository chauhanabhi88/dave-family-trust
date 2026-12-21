<?php

use Illuminate\Support\Facades\Storage;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

beforeEach(function () {
    Storage::fake('public');
    actingAsAdmin();
});

function storedPhoto(array $attributes = []): GalleryPhoto
{
    $photo = GalleryPhoto::factory()->create($attributes);
    Storage::disk('public')->put($photo->image, 'x');
    Storage::disk('public')->put($photo->thumbnail, 'x');

    return $photo;
}

it('removes the row and both files', function () {
    $photo = storedPhoto();

    $this->deleteJson(route('admin.gallery_photo.delete', $photo->id))->assertOk();

    expect(GalleryPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing([$photo->image, $photo->thumbnail]);
});

it('mass deletes only inside the given album', function () {
    $album = GalleryAlbum::factory()->create();
    $a = storedPhoto(['album_id' => $album->id]);
    $b = storedPhoto(['album_id' => $album->id]);
    $other = storedPhoto();

    $this->deleteJson(route('admin.gallery_photo.mass_delete', $album->id), ['ids' => [$a->id, $other->id]])->assertUnprocessable();
    expect(GalleryPhoto::count())->toBe(3);

    $this->deleteJson(route('admin.gallery_photo.mass_delete', $album->id), ['ids' => [$a->id, $b->id]])->assertOk();

    expect(GalleryPhoto::pluck('id')->all())->toBe([$other->id]);
    Storage::disk('public')->assertMissing([$a->image, $a->thumbnail, $b->image, $b->thumbnail]);
    Storage::disk('public')->assertExists([$other->image, $other->thumbnail]);
});

it('removes the photo files when an album is deleted for good', function () {
    $album = GalleryAlbum::factory()->create();
    $photo = storedPhoto(['album_id' => $album->id]);

    $album->forceDelete();

    expect(GalleryPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing([$photo->image, $photo->thumbnail]);
});
