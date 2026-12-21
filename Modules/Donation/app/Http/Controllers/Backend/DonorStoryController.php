<?php

namespace Modules\Donation\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Donation\Actions\SaveDonorStory;
use Modules\Donation\Http\Requests\Backend\DonorStoryRequest;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Website\Http\Controllers\Backend\AbstractWebsiteController;
use Modules\Website\Repositories\WebsiteEntityRepository;

class DonorStoryController extends AbstractWebsiteController
{
    public function __construct(private DonorStoryRepository $repo)
    {
        parent::__construct();
    }

    protected function moduleKey(): string
    {
        return 'donation';
    }

    protected function entityKey(): string
    {
        return 'donor_story';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return trim($model->donor_name.($model->city ? ' · '.$model->city : ''));
    }

    protected function formData($model): array
    {
        return ['fromDonation' => (bool) $model?->isFromDonation()];
    }

    public function store(DonorStoryRequest $request, SaveDonorStory $save)
    {
        return $this->save($request, $save, null);
    }

    public function update(DonorStoryRequest $request, SaveDonorStory $save)
    {
        return $this->save($request, $save, DonorStory::findOrFail($request->route('id')));
    }

    /**
     * A story without the donor's consent cannot be switched on.
     */
    public function updateStatus(Request $request)
    {
        $story = DonorStory::find($request->get('id'));

        if ($story && $request->get('status') == config('core.enabled') && $story->consent_confirmed !== (int) config('core.yes')) {
            $gridRequest = new Request;
            $gridRequest->merge([
                'active_menu_id' => $request->get('active_menu_id'),
                'message' => trans('donation::donor_story.messages.consent_required'),
            ]);

            return $this->filters($gridRequest);
        }

        return parent::updateStatus($request);
    }

    private function save(DonorStoryRequest $request, SaveDonorStory $save, ?DonorStory $story)
    {
        $created = $story === null;

        try {
            $story = $save(
                $story,
                $this->prepare($request->validated('donor_story')),
                $request->file('photo'),
                $request->boolean('remove_photo'),
                $request->user(),
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $this->lang('messages.save_failed'));
        }

        $message = $this->lang($created ? 'messages.created_success' : 'messages.updated_success');
        $route = $request->input('snc')
            ? route('admin.donor_story.edit', updateUrlParams([$story->id]))
            : route('admin.donor_story.index', updateUrlParams());

        return redirect($route)->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data): array
    {
        if (! empty($data['donation_date'])) {
            $data['donation_date'] = Carbon::createFromFormat(config('core.encrypt.php_datepicker_format'), $data['donation_date'])->toDateString();
        }

        return $data;
    }
}
