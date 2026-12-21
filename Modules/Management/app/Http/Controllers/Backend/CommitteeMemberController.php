<?php

namespace Modules\Management\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Management\Http\Requests\CommitteeMember\CreateRequest;
use Modules\Management\Http\Requests\CommitteeMember\UpdateRequest;
use Modules\Management\Repositories\CommitteeMemberRepository;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class CommitteeMemberController extends AbstractManagementController
{
    public function __construct(private CommitteeMemberRepository $repo, private CommitteeRepository $committees)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'committee_member';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->name.' — '.$model->role;
    }

    /**
     * The committee select. A new member starts in the committee the list is filtered to.
     */
    protected function formData($model): array
    {
        return [
            'committeeOptions' => $this->committees->options(),
            'selectedCommittee' => $model->committee_id ?? getSessionFilter($this->configName(), 'committee_id'),
        ];
    }

    protected function prepareData(Request $request, array $data, $model = null): array
    {
        return $this->handlePhoto($request, parent::prepareData($request, $data, $model), 'management/committee-members');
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
     * Members are ordered within their committee, so one has to be picked first.
     */
    public function sort()
    {
        try {
            $options = $this->committees->options();
            $committeeId = (int) request()->query('committee_id', getSessionFilter($this->configName(), 'committee_id'));
            $committeeId = array_key_exists($committeeId, $options) ? $committeeId : null;

            $items = $committeeId
                ? $this->repo->sortListFor($committeeId)->map(fn ($model) => ['id' => $model->id, 'label' => $this->sortLabel($model)])
                : collect();

            return view('website::backend.layouts.sort', [
                'module' => $this->moduleKey(),
                'entity' => $this->entityKey(),
                'items' => $items,
                'committeeOptions' => $options,
                'selectedCommittee' => $committeeId,
                'saveParams' => ['committee_id' => $committeeId],
            ]);
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function saveSort(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'committee_id' => 'required|integer|exists:committee,id,deleted_at,NULL',
            'order' => 'required|array|min:1',
            'order.*' => 'integer',
        ]);

        try {
            $this->repo->reorder($validated['order'], ['committee_id' => (int) $validated['committee_id']]);

            return response()->json(['type' => 'success', 'message' => $this->lang('messages.sorted_success')]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()], 422);
        }
    }
}
