<?php

namespace Modules\Management\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Website\Http\Controllers\Backend\AbstractWebsiteController;

/**
 * The Website action set, reading the Management module's views, lang files and config, plus
 * the photo handling the people lists share.
 */
abstract class AbstractManagementController extends AbstractWebsiteController
{
    protected function moduleKey(): string
    {
        return 'management';
    }

    protected function prepareData(Request $request, array $data, $model = null): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /**
     * Store a new photo, or clear the current one when "remove photo" is ticked. The old files
     * are deleted by the model once the row is saved.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function handlePhoto(Request $request, array $data, string $folder): array
    {
        $data = Arr::except($data, ['photo', 'photo_thumb', 'remove_photo']);
        $file = $request->file($this->entityKey().'.photo');

        if ($file) {
            $max = config('management.photo.max');
            $thumb = config('management.photo.thumb');
            $stored = $this->repository()->storeImage($file, $folder, [
                'max_width' => $max,
                'max_height' => $max,
                'fit' => 'scale',
                'thumb' => ['w' => $thumb, 'h' => $thumb, 'fit' => 'cover'],
            ], 'public');

            $data['photo'] = $stored['path'];
            $data['photo_thumb'] = $stored['thumb'];
        } elseif ($request->boolean($this->entityKey().'.remove_photo')) {
            $data['photo'] = null;
            $data['photo_thumb'] = null;
        }

        return $data;
    }
}
