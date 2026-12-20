<?php

namespace Modules\Website\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Http\Requests\Bulletin\CreateRequest;
use Modules\Website\Http\Requests\Bulletin\UpdateRequest;
use Modules\Website\Repositories\BulletinRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class BulletinController extends AbstractWebsiteController
{
    public function __construct(private BulletinRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'bulletin';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->title;
    }

    /**
     * Store the uploaded PDF and record its path and size. A replaced PDF is removed once the
     * new row data is ready; a soft-deleted bulletin keeps its file.
     */
    protected function prepareData(Request $request, array $data, $model = null): array
    {
        unset($data['file']);
        $file = $request->file('bulletin.file');

        if ($file) {
            $stored = $this->repo->uploadPdf($file, 'website/bulletins');
            $data['file'] = $stored['path'];
            $data['file_size'] = $stored['size'];

            if ($model && $model->file) {
                Storage::disk('public')->delete($model->file);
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
