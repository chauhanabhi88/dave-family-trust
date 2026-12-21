<?php

use Modules\Gallery\Database\Seeders\GalleryColumnSeeder;
use Modules\Gallery\Database\Seeders\GalleryMenuSeeder;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

beforeEach(function () {
    $this->seed(GalleryMenuSeeder::class);
    $this->seed(GalleryColumnSeeder::class);
    actingAsAdmin();
});

function albumData(array $overrides = []): array
{
    return ['gallery_album' => array_merge([
        'title' => 'Annual Function 2026', 'slug' => 'annual-function-2026', 'album_date' => '15-08-2026', 'status' => 1,
    ], $overrides)];
}

it('renders the grid create edit and sort screens', function () {
    $album = GalleryAlbum::factory()->create(['title' => 'Listed Album']);
    GalleryPhoto::factory()->count(2)->create(['album_id' => $album->id]);

    $this->get(route('admin.gallery_album.index'))->assertOk()->assertSee('Listed Album')->assertSee(route('admin.gallery_photo.index', $album->id), false);
    $this->get(route('admin.gallery_album.create'))->assertOk()->assertSee('gallery_album[title]', false);
    $this->get(route('admin.gallery_album.edit', $album->id))->assertOk()->assertSee('Listed Album');
    $this->get(route('admin.gallery_album.sort'))->assertOk()->assertSee('Listed Album');
});

it('creates an album and converts the album date', function () {
    $this->post(route('admin.gallery_album.store'), albumData(['meta_description' => 'Photos of the day']))->assertRedirect()->assertSessionHas('success');

    $album = GalleryAlbum::sole();

    expect($album->album_date->format('Y-m-d'))->toBe('2026-08-15')
        ->and($album->sort_order)->toBe(0)
        ->and($album->meta_description)->toBe('Photos of the day');
});

it('validates the title and keeps the slug unique, deleted albums included', function () {
    GalleryAlbum::factory()->create(['slug' => 'taken'])->delete();

    $this->post(route('admin.gallery_album.store'), albumData(['title' => '', 'slug' => 'taken']))
        ->assertSessionHasErrors(['gallery_album.title', 'gallery_album.slug']);
    $this->post(route('admin.gallery_album.store'), albumData(['slug' => 'has space', 'album_date' => '2026-08-15']))
        ->assertSessionHasErrors(['gallery_album.slug', 'gallery_album.album_date']);

    expect(GalleryAlbum::count())->toBe(0);
});

it('updates an album keeping its own slug and never takes a cover from the form', function () {
    $album = GalleryAlbum::factory()->create(['slug' => 'mine']);
    $other = GalleryPhoto::factory()->create();

    $this->put(route('admin.gallery_album.update', $album->id), albumData(['slug' => 'mine', 'title' => 'Renamed', 'cover_photo_id' => $other->id]))
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($album->fresh()->title)->toBe('Renamed')->and($album->fresh()->cover_photo_id)->toBeNull();
});

it('toggles the status', function () {
    $album = GalleryAlbum::factory()->create();

    $this->post(route('admin.gallery_album.update_status'), ['id' => $album->id, 'status' => 2])->assertJson(['type' => 'success']);

    expect($album->fresh()->status)->toBe(2);
});

it('soft deletes albums and keeps their photos', function () {
    $first = GalleryAlbum::factory()->create();
    $second = GalleryAlbum::factory()->create();
    GalleryPhoto::factory()->create(['album_id' => $first->id]);

    $this->delete(route('admin.gallery_album.delete', $first->id))->assertRedirect();
    $this->delete(route('admin.gallery_album.mass_delete'), ['idsToDelete' => (string) $second->id])->assertRedirect();

    expect(GalleryAlbum::count())->toBe(0)
        ->and(GalleryAlbum::withTrashed()->count())->toBe(2)
        ->and(GalleryPhoto::count())->toBe(1);
});

it('saves a dragged order', function () {
    [$a, $b, $c] = GalleryAlbum::factory()->count(3)->create()->all();

    $this->postJson(route('admin.gallery_album.sort.save'), ['order' => [$c->id, $a->id, $b->id]])->assertJson(['type' => 'success']);

    expect(GalleryAlbum::orderBy('sort_order')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});

it('filters the grid by title', function () {
    GalleryAlbum::factory()->create(['title' => 'Navratri Night']);
    GalleryAlbum::factory()->create(['title' => 'Blood Donation Camp']);

    $html = $this->post(route('admin.gallery_album.filters'), ['title' => 'Navratri'])->json('content.html');

    expect($html)->toContain('Navratri Night')->not->toContain('Blood Donation Camp');
});
