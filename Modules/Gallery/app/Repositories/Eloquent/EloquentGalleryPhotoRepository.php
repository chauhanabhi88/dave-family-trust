<?php

namespace Modules\Gallery\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Concerns\Reorderable;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;
use Modules\Gallery\Repositories\GalleryPhotoRepository;

class EloquentGalleryPhotoRepository extends EloquentBaseRepository implements GalleryPhotoRepository
{
    use Reorderable;

    public function forAlbum(int $albumId): Collection
    {
        return $this->model->newQuery()->where('album_id', $albumId)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function append(int $albumId, array $data): GalleryPhoto
    {
        return DB::transaction(function () use ($albumId, $data) {
            // Locking the album keeps two uploads from taking the same position.
            GalleryAlbum::query()->lockForUpdate()->findOrFail($albumId);
            $last = (int) $this->model->newQuery()->where('album_id', $albumId)->max('sort_order');

            return $this->model->newQuery()->create(['album_id' => $albumId, 'sort_order' => $last + 1] + $data);
        });
    }
}
