<?php

use Illuminate\Support\Facades\DB;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

it('lists only enabled, non deleted albums in order with cover and count', function () {
    $second = GalleryAlbum::factory()->create(['title' => 'Second Album', 'sort_order' => 2]);
    $first = GalleryAlbum::factory()->create(['title' => 'First Album', 'sort_order' => 1]);
    GalleryAlbum::factory()->disabled()->create(['title' => 'Hidden Album']);
    GalleryAlbum::factory()->create(['title' => 'Removed Album'])->delete();
    GalleryPhoto::factory()->create(['album_id' => $first->id, 'sort_order' => 1]);
    $cover = GalleryPhoto::factory()->create(['album_id' => $first->id, 'sort_order' => 2]);
    $first->update(['cover_photo_id' => $cover->id]);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertSeeInOrder(['First Album', 'Second Album'])
        ->assertSee($cover->thumb_url, false)
        ->assertSee('2 photos')
        ->assertDontSee('Hidden Album')
        ->assertDontSee('Removed Album')
        ->assertSee(route('gallery.album', $second->slug), false);
});

it('opens the first album photos below the cards', function () {
    $album = GalleryAlbum::factory()->create();
    $photo = GalleryPhoto::factory()->create(['album_id' => $album->id, 'caption' => 'Lamp lighting']);

    $this->get(route('gallery.index'))->assertOk()->assertSee('data-lightbox-src="'.$photo->url.'"', false)->assertSee('Lamp lighting');
});

it('shows an empty state without albums', function () {
    $this->get(route('gallery.index'))->assertOk()->assertSee(trans('gallery::frontend.empty'));
});

it('runs the same number of queries for any number of albums', function () {
    $make = fn (int $count) => GalleryAlbum::factory()->count($count)->create()
        ->each(fn (GalleryAlbum $album) => GalleryPhoto::factory()->count(2)->create(['album_id' => $album->id]));
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('gallery.index'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $make(3);
    $this->get(route('gallery.index'));
    $few = $count->call($this);
    $make(7);

    expect($count->call($this))->toBe($few);
});

it('links the gallery from the public menu', function () {
    $this->get('/')->assertOk()->assertSee(route('gallery.index'), false);
});
