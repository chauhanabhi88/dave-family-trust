<?php

namespace Modules\Management\Http\Controllers\Backend;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Modules\Management\Http\Requests\Committee\CreateRequest;
use Modules\Management\Http\Requests\Committee\UpdateRequest;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class CommitteeController extends AbstractManagementController
{
    public function __construct(private CommitteeRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'committee';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->name;
    }

    /**
     * Images dropped into the description sit in the Summernote temp folder until the save.
     */
    protected function prepareData(Request $request, array $data, $model = null): array
    {
        $data = parent::prepareData($request, $data, $model);
        $data['description'] = $this->replaceSummernoteImageContent($data['description'] ?? null, 'management/committees');

        return $data;
    }

    public function create()
    {
        $this->addEditorAssets();

        return parent::create();
    }

    public function edit(Request $request)
    {
        $this->addEditorAssets();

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

    /**
     * Open the member list already filtered to this committee.
     */
    public function members(Request $request): RedirectResponse
    {
        $committee = $this->repo->find($request->id);
        if (! $committee) {
            return redirect()->route('admin.committee.index', updateUrlParams())->with('error', trans('core::core.messages.not_found'));
        }

        $filterKey = strtolower(config('management.committee_member.name')).'_filter';
        Session::forget($filterKey);
        Session::put($filterKey.'.committee_id', $committee->id);

        return redirect()->route('admin.committee_member.index', updateUrlParams());
    }

    protected function addEditorAssets(): void
    {
        $this->getAssetManager()->addAsset('modules/theme/backend/js/jquery.slug.js');
        $this->getAssetManager()->addAsset('modules/pages/js/summernote.min.js');
        $this->getAssetManager()->addAsset('modules/pages/css/summernote.css');
    }
}
