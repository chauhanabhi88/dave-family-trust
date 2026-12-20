<?php

namespace Modules\Website\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Http\Requests\Advertisement\CreateRequest;
use Modules\Website\Http\Requests\Advertisement\UpdateRequest;
use Modules\Website\Repositories\AdvertisementRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class AdvertisementController extends AbstractWebsiteController
{
    public function __construct(private AdvertisementRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'advertisement';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->title.($model->advertiser_name ? ' — '.$model->advertiser_name : '');
    }

    /**
     * The ad is shown whole in a 5:6 tile, so the image is only scaled down to fit inside
     * 1000x1200 (never cropped), with a 500 px wide thumbnail for the strip.
     */
    protected function prepareData(Request $request, array $data, $model = null): array
    {
        unset($data['image']);
        $file = $request->file('advertisement.image');

        if ($file) {
            $size = config('website.images.advertisement');
            $stored = $this->repo->storeImage($file, 'website/advertisements', [
                'max_width' => $size['max_width'],
                'max_height' => $size['max_height'],
                'fit' => 'scale',
                'thumb' => ['w' => $size['thumb_width'], 'fit' => 'scale'],
            ], 'public');

            $data['image'] = $stored['path'];
            $data['image_thumb'] = $stored['thumb'];

            if ($model) {
                Storage::disk('public')->delete(array_filter([$model->image, $model->image_thumb]));
            }
        }

        return $data;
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
