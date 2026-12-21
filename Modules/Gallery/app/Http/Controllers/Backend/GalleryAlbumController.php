<?php

namespace Modules\Gallery\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Modules\Gallery\Http\Requests\Album\CreateRequest;
use Modules\Gallery\Http\Requests\Album\UpdateRequest;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Website\Http\Controllers\Backend\AbstractWebsiteController;
use Modules\Website\Repositories\WebsiteEntityRepository;

class GalleryAlbumController extends AbstractWebsiteController
{
    public function __construct(private GalleryAlbumRepository $repo)
    {
        parent::__construct();
    }

    protected function moduleKey(): string
    {
        return 'gallery';
    }

    protected function entityKey(): string
    {
        return 'gallery_album';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->title;
    }

    protected function prepareData(Request $request, array $data, $model = null): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        // The cover is chosen on the photo screen, never from this form.
        unset($data['cover_photo_id']);

        return $data;
    }

    public function create()
    {
        $this->getAssetManager()->addAsset('modules/theme/backend/js/jquery.slug.js');

        return parent::create();
    }

    public function edit(Request $request)
    {
        $this->getAssetManager()->addAsset('modules/theme/backend/js/jquery.slug.js');

        return parent::edit($request);
    }

    public function store(CreateRequest $request)
    {
        return $this->storeEntity($request);
    }

    public function update(UpdateRequest $request)
    {
        return $this->updateEntity($request);
    }
}
