<?php

namespace Modules\Gallery\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;

/**
 * A photo row only; tests that need the files put them on the faked disk themselves.
 *
 * @extends Factory<GalleryPhoto>
 */
class GalleryPhotoFactory extends Factory
{
    protected $model = GalleryPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::random(20).'.jpg';

        return [
            'album_id' => GalleryAlbum::factory(),
            'image' => 'gallery/test/'.$name,
            'thumbnail' => 'gallery/test/thumbnails/'.$name,
            'width' => 1600,
            'height' => 1200,
            'file_size' => 100000,
        ];
    }
}
