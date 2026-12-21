<?php

use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

it('shows the photos in their order with their captions', function () {
    $album = GalleryAlbum::factory()->create(['title' => 'Sports Day', 'meta_description' => 'Races and prizes', 'description' => "Line one\nLine <two>"]);
    $last = GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 2, 'caption' => 'Closing']);
    $first = GalleryPhoto::factory()->create(['album_id' => $album->id, 'sort_order' => 1, 'caption' => 'Opening "race"']);

    $this->get(route('gallery.album', $album->slug))
        ->assertOk()
        ->assertSee('Sports Day')
        ->assertSee('Races and prizes')
        ->assertSee('Line &lt;two&gt;', false)
        ->assertSeeInOrder(['data-lightbox-src="'.$first->url.'"', 'data-lightbox-src="'.$last->url.'"'], false)
        ->assertSee('data-lightbox-caption="Opening &quot;race&quot;"', false)
        ->assertSee($first->url)
        ->assertSee('role="dialog"', false);
});

it('highlights the open album in the album strip', function () {
    $open = GalleryAlbum::factory()->create();
    GalleryAlbum::factory()->create(['title' => 'Another Album']);

    $this->get(route('gallery.album', $open->slug))->assertOk()->assertSee('Another Album')->assertSee('aria-current="page"', false);
});

it('answers 404 for a disabled, deleted or unknown album', function () {
    $disabled = GalleryAlbum::factory()->disabled()->create();
    $deleted = GalleryAlbum::factory()->create();
    $deleted->delete();

    foreach ([$disabled->slug, $deleted->slug, 'no-such-album'] as $slug) {
        $this->get('/gallery/'.$slug)->assertNotFound();
    }
});
