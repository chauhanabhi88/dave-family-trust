<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

beforeEach(function () {
    Storage::fake('public');
    actingAsAdmin();
});

it('renders the photo manager with its upload limits', function () {
    $album = GalleryAlbum::factory()->create(['title' => 'Picnic']);
    GalleryPhoto::factory()->create(['album_id' => $album->id, 'caption' => 'At the lake']);

    $this->get(route('admin.gallery_photo.index', $album->id))
        ->assertOk()
        ->assertSee('Picnic')
        ->assertSee('At the lake')
        ->assertSee('photo-manager.js', false)
        ->assertSee(route('admin.gallery_photo.upload', $album->id), false)
        ->assertSee('data-max-bytes', false);
});

it('resizes an upload and makes a square thumbnail', function () {
    $album = GalleryAlbum::factory()->create();

    $response = $this->post(route('admin.gallery_photo.upload', $album->id), ['file' => UploadedFile::fake()->image('a.jpg', 4000, 3000)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonStructure(['id', 'thumb_url', 'url', 'caption', 'is_cover']);

    $photo = GalleryPhoto::findOrFail($response->json('id'));
    $disk = Storage::disk('public');

    expect([$photo->width, $photo->height])->toBe([1920, 1440])
        ->and($photo->image)->toStartWith('gallery/'.$album->id.'/')
        ->and($photo->thumbnail)->toStartWith('gallery/'.$album->id.'/thumbnails/')
        ->and(array_slice(getimagesizefromstring($disk->get($photo->image)), 0, 2))->toBe([1920, 1440])
        ->and(array_slice(getimagesizefromstring($disk->get($photo->thumbnail)), 0, 2))->toBe([600, 600])
        ->and($photo->file_size)->toBe($disk->size($photo->image));
});

it('appends each upload after the last photo', function () {
    $album = GalleryAlbum::factory()->create();
    GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 7]);

    foreach (['a.jpg', 'b.png'] as $name) {
        $this->postJson(route('admin.gallery_photo.upload', $album->id), ['file' => UploadedFile::fake()->image($name, 300, 200)])->assertCreated();
    }

    expect($album->photos()->pluck('sort_order')->all())->toBe([7, 8, 9]);
});

it('rejects files that are not an allowed image', function (Closure $file) {
    $album = GalleryAlbum::factory()->create();

    $this->postJson(route('admin.gallery_photo.upload', $album->id), ['file' => $file()])->assertUnprocessable()->assertJsonValidationErrors('file');

    expect(GalleryPhoto::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'gif' => [fn () => UploadedFile::fake()->image('a.gif', 100, 100)],
    'too large' => [fn () => UploadedFile::fake()->image('a.jpg', 100, 100)->size(11 * 1024)],
    'pdf' => [fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
]);

it('answers 404 for an unknown or deleted album', function () {
    $album = GalleryAlbum::factory()->create();
    $album->delete();

    foreach ([999999, $album->id] as $id) {
        $this->postJson(route('admin.gallery_photo.upload', $id), ['file' => UploadedFile::fake()->image('a.jpg', 100, 100)])->assertNotFound();
    }

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('saves a caption as plain text and clears it', function () {
    $photo = GalleryPhoto::factory()->create();

    $this->postJson(route('admin.gallery_photo.caption', $photo->id), ['caption' => ' <b>Prize</b> giving '])->assertOk()->assertJson(['caption' => 'Prize giving']);
    expect($photo->fresh()->caption)->toBe('Prize giving');

    $this->postJson(route('admin.gallery_photo.caption', $photo->id), ['caption' => ''])->assertOk();
    expect($photo->fresh()->caption)->toBeNull();

    $this->postJson(route('admin.gallery_photo.caption', $photo->id), ['caption' => str_repeat('a', 256)])->assertUnprocessable();
});
