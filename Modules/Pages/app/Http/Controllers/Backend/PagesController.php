<?php

namespace Modules\Pages\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Pages\Http\Requests\CreateRequest;
use Modules\Pages\Http\Requests\UpdateRequest;
use Modules\Pages\Models\Pages;
use Modules\Pages\Repositories\PagesRepository;

class PagesController extends BackendController
{
    protected $page = null;

    protected $pageEntity = null;

    public function __construct(PagesRepository $page, Pages $pageEntity)
    {
        parent::__construct();
        $this->page = $page;
        $this->pageEntity = $pageEntity;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        try {
            if (function_exists('getPerPageForModule')) {
                $perPage = getPerPageForModule(config('pages.name'), $request->get('per_page'));
                $request->merge(['per_page' => $perPage]);
            }
            $languageOptions = getLanguageOptions(true);
            $statusOptions = $this->page->getStatusOptions(true);
            $collection = $this->page->pagination($request);
            $filters = $this->page->getFilters($request, $languageOptions, $statusOptions);
            $activeMenuId = getActiveMenuId($request);
            $columns = getColumnObject()->getColumns($activeMenuId);

            return view('pages::backend.index', compact('request', 'collection', 'columns', 'filters', 'statusOptions', 'languageOptions', 'activeMenuId'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function filters(Request $request)
    {
        try {
            if (function_exists('getPerPageForModule')) {
                $perPage = getPerPageForModule(config('pages.name'), $request->get('per_page'));
                $request->merge(['per_page' => $perPage]);
            }
            setFilterSession(config('pages.name'), $request);
            $languageOptions = getLanguageOptions(true);
            $statusOptions = $this->page->getStatusOptions(true);
            $filters = $this->page->getFilters($request, $languageOptions, $statusOptions);
            $collection = $this->page->pagination($request);
            $activeMenuId = getActiveMenuId($request, 'admin.page.index');
            $columns = getColumnObject()->getColumns($activeMenuId);

            $content = view('pages::backend.partials.grid', compact('request', 'collection', 'columns', 'filters', 'statusOptions', 'languageOptions', 'activeMenuId'));

            return response()->json([
                'type' => 'success',
                'content' => [
                    'element' => 'collection',
                    'html' => $content->__toString(),
                ],
                'message' => $request->get('message'),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create(PagesRepository $page)
    {
        try {
            $languageOptions = getLanguageOptions();
            $this->getAssetManager()->addAsset('modules/theme/backend/js/jquery.slug.js');
            $this->getAssetManager()->addAsset('modules/pages/js/summernote.min.js');
            $this->getAssetManager()->addAsset('modules/pages/css/summernote.css');

            return view('pages::backend.create', compact('page', 'languageOptions'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(CreateRequest $request, PagesRepository $page)
    {
        try {
            $params = $request->all();
            $languageOptions = $this->getLanguageOptions();
            if (isset($languageOptions) && ! empty($languageOptions)) {
                foreach ($languageOptions as $key => $language) {
                    $params[$key]['body'] = $this->replaceSummernoteImageContent($params[$key]['body'], strtolower(config('pages.name')));
                }
            }

            $params['status'] = (isset($params['status'])) ? config('core.enabled') : config('core.disabled');
            $params = $this->prepareKnowledgeFields($request, $params);
            $languageOptions = getLanguageOptions();
            $page = $this->page->create($params, $ignorefields = ['body']);
            if (isset($params['snc']) && $params['snc']) {
                return redirect()->route('admin.page.edit', updateUrlParams([$page->id]))->with('success', trans('pages::pages.messages.created_success'));
            }

            return redirect()->route('admin.page.index', updateUrlParams())->with('success', trans('pages::pages.messages.created_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.create', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit(Request $request, PagesRepository $page)
    {
        try {
            $id = $request->id;
            if (! $id) {
                throw new \Exception(trans('pages::pages.messages.data_invalid'));
            }
            $languageOptions = getLanguageOptions();
            $this->getAssetManager()->addAsset('modules/theme/backend/js/jquery.slug.js');
            $this->getAssetManager()->addAsset('modules/pages/js/summernote.min.js');
            $this->getAssetManager()->addAsset('modules/pages/css/summernote.css');
            $pageRepository = $page;
            $statusOptions = $pageRepository->getStatusOptions();
            $page = $this->page->find($id);
            if (! $page) {
                throw new \Exception(trans('pages::pages.messages.data_invalid'));
            }

            return view('pages::backend.edit', compact('page', 'pageRepository', 'languageOptions', 'statusOptions'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.index', updateUrlParams())->with('error', $e->getMessage());
        }

    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function update(UpdateRequest $request)
    {
        try {
            $id = $request->id;
            if (! $id) {
                throw new \Exception(trans('pages::pages.messages.data_invalid'));
            }
            $params = $request->all();
            $page = $this->page->find($id);
            if (! $page) {
                throw new \Exception(trans('pages::pages.messages.data_invalid'));
            }
            $params['status'] = (isset($params['status'])) ? config('core.enabled') : config('core.disabled');

            $languageOptions = $this->getLanguageOptions();
            if (isset($languageOptions) && ! empty($languageOptions)) {
                foreach ($languageOptions as $key => $language) {
                    $params[$key]['body'] = $this->replaceSummernoteImageContent($params[$key]['body'], strtolower(config('pages.name')));
                }
            }

            $params = $this->prepareKnowledgeFields($request, $params, $page);
            $this->page->update($page, $params, $ignorefields = ['body']);
            if (isset($params['snc']) && $params['snc']) {
                return redirect()->route('admin.page.edit', updateUrlParams([$id]))->with('success', trans('pages::pages.messages.updated_success'));
            }

            return redirect()->route('admin.page.index', updateUrlParams())->with('success', trans('pages::pages.messages.updated_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.edit', updateUrlParams([$id]))->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function delete(Request $request)
    {
        try {
            $this->page->deleteRecord($request);

            return redirect()->route('admin.page.index', updateUrlParams())->with('success', trans('pages::pages.messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Remove Selected / All resource from storage
     */
    public function massDelete(Request $request)
    {
        try {
            $this->page->destroyMultiple($request);

            return redirect()->route('admin.page.index', updateUrlParams())->with('success', trans('pages::pages.messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Turn the knowledge-page form fields into column values: store or remove the PDF and the
     * share image, delete the files they replace, and default the flags to "no".
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function prepareKnowledgeFields(Request $request, array $params, ?Pages $page = null): array
    {
        $params['show_in_menu'] = (int) ($params['show_in_menu'] ?? config('core.no')) === (int) config('core.yes') ? config('core.yes') : config('core.no');
        $params['show_in_quick_links'] = (int) ($params['show_in_quick_links'] ?? config('core.no')) === (int) config('core.yes') ? config('core.yes') : config('core.no');
        $params['sort_order'] = (int) ($params['sort_order'] ?? 0);

        if (! isset($params['page_type'])) {
            unset($params['page_type']);
        }

        unset($params['pdf_file'], $params['share_image']);

        if ($file = $request->file('pdf_file')) {
            $stored = $this->page->uploadPdf($file, 'pages/pdf');
            $this->deletePublicFile($page?->pdf_file);
            $params['pdf_file'] = $stored['path'];
            $params['pdf_size'] = $stored['size'];
        } elseif ($page && $request->boolean('remove_pdf')) {
            $this->deletePublicFile($page->pdf_file);
            $params['pdf_file'] = null;
            $params['pdf_size'] = null;
        }

        if ($file = $request->file('share_image')) {
            $stored = $this->page->storeImage($file, 'pages/share', ['max_width' => 1200, 'max_height' => 630, 'fit' => 'cover', 'quality' => 80], 'public');
            $this->deletePublicFile($page?->share_image);
            $params['share_image'] = $stored['path'];
        } elseif ($page && $request->boolean('remove_share_image')) {
            $this->deletePublicFile($page->share_image);
            $params['share_image'] = null;
        }

        return $params;
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Drag-and-drop ordering of the knowledge pages (the order of the Knowledge menu).
     */
    public function sort()
    {
        try {
            $items = Pages::knowledge()->ordered()->with('translations')->get()->map(fn (Pages $page) => [
                'id' => $page->id,
                'label' => $page->translations->firstWhere('locale', app()->getLocale())?->title ?: $page->slug,
            ]);

            return view('pages::backend.sort', compact('items'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.page.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function saveSort(Request $request): JsonResponse
    {
        $validated = $request->validate(['order' => 'required|array|min:1', 'order.*' => 'integer']);

        try {
            $this->page->reorder($validated['order'], ['page_type' => Pages::TYPE_KNOWLEDGE]);

            return response()->json(['type' => 'success', 'message' => trans('pages::pages.messages.reordered')]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function updateStatus(Request $request)
    {
        if ($request->get('id')) {
            $id = $request->get('id');
            $status = $request->get('status');
            $pageRow = $this->page->find($id);
            $status = ($status == 1) ? 1 : 2;
            $params = ['status' => $status];
            $this->page->update($pageRow, $params);
        }
        $gridRequest = new Request;
        $gridRequest->merge([
            'active_menu_id' => $request->get('active_menu_id'),
            'message' => trans('core::core.messages.status_change_success'),
        ]);

        return $this->filters($gridRequest);
    }
}
