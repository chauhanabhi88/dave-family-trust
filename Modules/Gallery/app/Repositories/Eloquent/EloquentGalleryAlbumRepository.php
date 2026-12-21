<?php

namespace Modules\Gallery\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Website\Repositories\Eloquent\AbstractWebsiteRepository;

class EloquentGalleryAlbumRepository extends AbstractWebsiteRepository implements GalleryAlbumRepository
{
    protected function moduleKey(): string
    {
        return 'gallery';
    }

    protected function entityKey(): string
    {
        return 'gallery_album';
    }

    protected function dateFields(): array
    {
        return ['album_date'];
    }

    protected function extraFilters($request): array
    {
        return [
            [
                'type' => 'text',
                'name' => 'title',
                'row' => 1,
                'value' => $this->filterValue($request, 'title'),
                'options' => ['placeholder' => trans('gallery::gallery_album.labels.title'), 'class' => 'form-control'],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $title = $this->filterValue($request, 'title');
        if ($title !== null) {
            $collection->where($this->model->getTable().'.title', 'LIKE', "%{$title}%");
        }
    }

    public function filter($request): Builder
    {
        return parent::filter($request)->with(['cover', 'firstPhoto'])->withCount('photos');
    }

    public function forIndex(): Collection
    {
        return $this->model->newQuery()->enabled()->ordered()->with(['cover', 'firstPhoto'])->withCount('photos')->get();
    }

    public function findEnabledBySlug(string $slug): ?GalleryAlbum
    {
        return $this->model->newQuery()->enabled()->where('slug', $slug)->with(['photos', 'cover'])->first();
    }
}
