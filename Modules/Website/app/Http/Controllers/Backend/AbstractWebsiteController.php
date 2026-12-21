<?php

namespace Modules\Website\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Website\Repositories\WebsiteEntityRepository;

/**
 * The standard backend action set (index / filters / create / store / edit / update / updateStatus /
 * delete / massDelete) plus the drag-and-drop sort pair, shared by the Website entities.
 *
 * A concrete controller names its entity key (`important_date`, `bulletin`, ...), supplies the
 * repository, and declares `store()` / `update()` with its own FormRequest, delegating to
 * `storeEntity()` / `updateEntity()`.
 */
abstract class AbstractWebsiteController extends BackendController
{
    abstract protected function entityKey(): string;

    abstract protected function repository(): WebsiteEntityRepository;

    /**
     * Text shown for a row on the sort page.
     */
    abstract protected function sortLabel($model): string;

    /**
     * Change the validated form data before it is saved (file uploads, audit fields).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepareData(Request $request, array $data, $model = null): array
    {
        return $data;
    }

    /**
     * Module that owns the entity: its config key, lang namespace and view namespace. Other
     * modules that reuse this action set override it.
     */
    protected function moduleKey(): string
    {
        return 'website';
    }

    /**
     * Extra variables for the create and edit forms (select options and the like).
     *
     * @return array<string, mixed>
     */
    protected function formData($model): array
    {
        return [];
    }

    protected function routeName(string $action): string
    {
        return 'admin.'.$this->entityKey().'.'.$action;
    }

    protected function configName(): string
    {
        return config($this->moduleKey().'.'.$this->entityKey().'.name');
    }

    protected function lang(string $key): string
    {
        return trans($this->moduleKey().'::'.$this->entityKey().'.'.$key);
    }

    /**
     * @return array<string, mixed>
     */
    protected function gridData(Request $request): array
    {
        if (function_exists('getPerPageForModule')) {
            $request->merge(['per_page' => getPerPageForModule($this->configName(), $request->get('per_page'))]);
        }

        $activeMenuId = getActiveMenuId($request, $this->routeName('index'));

        return [
            'module' => $this->moduleKey(),
            'entity' => $this->entityKey(),
            'request' => $request,
            'collection' => $this->repository()->pagination($request),
            'filters' => $this->repository()->getFilters($request),
            'columns' => getColumnObject()->getColumns($activeMenuId),
            'activeMenuId' => $activeMenuId,
            'statusOptions' => $this->repository()->getStatusOptions(),
        ];
    }

    public function index(Request $request)
    {
        try {
            return view('website::backend.layouts.index', $this->gridData($request));
        } catch (\Throwable $e) {
            return redirect(route('admin.dashboard.index', updateUrlParams()))->with('error', $e->getMessage());
        }
    }

    public function filters(Request $request): JsonResponse
    {
        try {
            setFilterSession($this->configName(), $request);
            $content = view('website::backend.layouts.grid', $this->gridData($request));

            return response()->json([
                'type' => 'success',
                'content' => ['element' => 'collection', 'html' => $content->__toString()],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function create()
    {
        try {
            return view('website::backend.layouts.create', [
                'module' => $this->moduleKey(),
                'entity' => $this->entityKey(),
                'model' => null,
                'statusOptions' => $this->repository()->getStatusOptions(),
                'yesNoOptions' => $this->repository()->getYesNoOptions(),
            ] + $this->formData(null));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request)
    {
        try {
            $model = $this->repository()->find($request->id);
            if (! $model) {
                throw new \Exception(trans('core::core.messages.not_found'));
            }

            return view('website::backend.layouts.edit', [
                'module' => $this->moduleKey(),
                'entity' => $this->entityKey(),
                'model' => $model,
                'statusOptions' => $this->repository()->getStatusOptions(),
                'yesNoOptions' => $this->repository()->getYesNoOptions(),
            ] + $this->formData($model));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Save a new row from the validated request.
     */
    protected function storeEntity(Request $request)
    {
        try {
            $data = $this->prepareData($request, $request->input($this->entityKey(), []));
            $model = $this->repository()->create($data);

            if ($request->input('snc')) {
                return redirect()->route($this->routeName('edit'), updateUrlParams([$model->id]))->with('success', $this->lang('messages.created_success'));
            }

            return redirect()->route($this->routeName('index'), updateUrlParams())->with('success', $this->lang('messages.created_success'));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('create'), updateUrlParams())->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Update an existing row from the validated request.
     */
    protected function updateEntity(Request $request)
    {
        try {
            $model = $this->repository()->find($request->id);
            if (! $model) {
                throw new \Exception(trans('core::core.messages.not_found'));
            }

            $data = $this->prepareData($request, $request->input($this->entityKey(), []), $model);
            $this->repository()->update($model, $data);

            if ($request->input('snc')) {
                return redirect()->route($this->routeName('edit'), updateUrlParams([$model->id]))->with('success', $this->lang('messages.updated_success'));
            }

            return redirect()->route($this->routeName('index'), updateUrlParams())->with('success', $this->lang('messages.updated_success'));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('edit'), updateUrlParams([$request->id]))->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request)
    {
        $gridRequest = new Request;
        $gridRequest->merge(['active_menu_id' => $request->get('active_menu_id')]);

        try {
            if ($request->get('id')) {
                $model = $this->repository()->find($request->get('id'));
                if (! $model) {
                    throw new \Exception(trans('core::core.messages.not_found'));
                }

                $status = $request->get('status') == config('core.enabled') ? config('core.enabled') : config('core.disabled');
                $this->repository()->update($model, ['status' => $status]);
                $gridRequest->merge(['message' => trans('core::core.messages.status_change_success')]);
            }
        } catch (\Throwable $e) {
            $gridRequest->merge(['message' => $e->getMessage()]);
        }

        return $this->filters($gridRequest);
    }

    public function delete(Request $request)
    {
        try {
            $this->repository()->deleteRecord($request);

            return redirect()->route($this->routeName('index'), updateUrlParams())->with('success', $this->lang('messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function massDelete(Request $request)
    {
        try {
            $this->repository()->destroyMultiple($request);

            return redirect()->route($this->routeName('index'), updateUrlParams())->with('success', $this->lang('messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function sort()
    {
        try {
            $items = $this->repository()->sortList()->map(fn ($model) => ['id' => $model->id, 'label' => $this->sortLabel($model)]);

            return view('website::backend.layouts.sort', ['module' => $this->moduleKey(), 'entity' => $this->entityKey(), 'items' => $items]);
        } catch (\Throwable $e) {
            return redirect()->route($this->routeName('index'), updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function saveSort(Request $request): JsonResponse
    {
        $validated = $request->validate(['order' => 'required|array|min:1', 'order.*' => 'integer']);

        try {
            $this->repository()->reorder($validated['order']);

            return response()->json(['type' => 'success', 'message' => $this->lang('messages.sorted_success')]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()], 422);
        }
    }
}
