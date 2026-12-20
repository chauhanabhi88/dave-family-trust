<?php

namespace Modules\Website\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Http\Requests\StudentCorner\CreateRequest;
use Modules\Website\Http\Requests\StudentCorner\UpdateRequest;
use Modules\Website\Repositories\StudentAchievementRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class StudentCornerController extends AbstractWebsiteController
{
    public function __construct(private StudentAchievementRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'student_corner';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->student_name.' — '.$model->achievement;
    }

    /**
     * Crop the photo to the 5:6 story tile (1000x1200 plus a 500x600 thumb) and record who gave
     * the guardian consent, and when, the first time it is ticked.
     */
    protected function prepareData(Request $request, array $data, $model = null): array
    {
        unset($data['photo']);
        $file = $request->file('student_corner.photo');

        if ($file) {
            $size = config('website.images.student');
            $stored = $this->repo->storeImage($file, 'website/student-corner/'.now()->format('Y'), [
                'max_width' => $size['width'],
                'max_height' => $size['height'],
                'fit' => 'cover',
                'thumb' => ['w' => $size['thumb_width'], 'h' => $size['thumb_height'], 'fit' => 'cover'],
            ], 'public');

            $data['photo'] = $stored['path'];
            $data['photo_thumb'] = $stored['thumb'];

            if ($model) {
                Storage::disk('public')->delete(array_filter([$model->photo, $model->photo_thumb]));
            }
        }

        $consentGiven = (int) ($data['guardian_consent'] ?? config('core.no')) === (int) config('core.yes');
        $alreadyRecorded = $model && $model->consent_recorded_at;

        if ($consentGiven && ! $alreadyRecorded) {
            $data['consent_recorded_by'] = $this->getAuthUser()?->id;
            $data['consent_recorded_at'] = now()->toDateTimeString();
        } elseif (! $consentGiven) {
            $data['consent_recorded_by'] = null;
            $data['consent_recorded_at'] = null;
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
