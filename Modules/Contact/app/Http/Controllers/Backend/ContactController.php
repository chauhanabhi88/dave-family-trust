<?php

namespace Modules\Contact\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Contact\Http\Requests\CreateRequest;
use Modules\Contact\Http\Requests\UpdateRequest;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Http\Controllers\BackendController;

class ContactController extends BackendController
{
    /**
     * @var ContactRepository
     */
    private $contact;

    public function __construct(ContactRepository $contact)
    {
        parent::__construct();
        $this->contact = $contact;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        try {
            applyLinkedFilters($request, config('contact.name'), ['is_read']);

            if (function_exists('getPerPageForModule')) {
                $perPage = getPerPageForModule(config('contact.name'), $request->get('per_page'));
                $request->merge(['per_page' => $perPage]);
            }
            $collection = $this->contact->pagination($request, ['type' => Contact::TYPE_CONTACT]);
            $filters = $this->contact->getFilters($request);
            $activeMenuId = getActiveMenuId($request);
            $columns = getColumnObject()->getColumns($activeMenuId);

            return view('contact::backend.index', compact('request', 'collection', 'columns', 'filters', 'activeMenuId'));
        } catch (\Throwable $e) {
            return redirect(route('admin.dashboard.index', updateUrlParams()))->with('error', $e->getMessage());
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
                $perPage = getPerPageForModule(config('contact.name'), $request->get('per_page'));
                $request->merge(['per_page' => $perPage]);
            }
            setFilterSession(config('contact.name'), $request);
            $filters = $this->contact->getFilters($request);
            $collection = $this->contact->pagination($request, ['type' => Contact::TYPE_CONTACT]);
            $activeMenuId = getActiveMenuId($request, 'admin.contact.index');
            $columns = getColumnObject()->getColumns($activeMenuId);

            $content = view('contact::backend.partials.grid', compact('request', 'collection', 'columns', 'filters', 'activeMenuId'));

            return response()->json([
                'type' => 'success',
                'content' => [
                    'element' => 'collection',
                    'html' => $content->__toString(),
                ],
            ]);
        } catch (\Exception $e) {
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
    public function create()
    {
        try {
            return view('contact::backend.create');
        } catch (\Throwable $e) {
            return redirect(route('admin.contact.index', updateUrlParams()))->with('error', $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        try {
            $data = $this->contact->export($request, ['type' => Contact::TYPE_CONTACT]);
            $columnNames = ['name', 'email', 'contact_number', 'type', 'is_read', 'created_at', 'content'];
            if (empty($data)) {
                return $this->contact->exportCsv($columnNames, [], 'ContactEnquiries');
            } else {
                return $this->contact->exportCsv($columnNames, $data, 'ContactEnquiries');
            }
        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(CreateRequest $request) {}

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit(Request $request)
    {
        try {
            $id = $request->id;
            if (! $id) {
                throw new \Exception(trans('contact::contact.messages.data_invalid'));
            }
            $contact = $this->contact->find($id);
            if (! $contact) {
                throw new \Exception(trans('contact::contact.messages.data_invalid'));
            }

            return view('contact::backend.edit', compact('contact'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.index', updateUrlParams())->with('error', $e->getMessage());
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
                throw new \Exception(trans('contact::contact.messages.data_invalid'));
            }
            $params = $request->all();

            $contact = $this->contact->find($id);
            if (! $contact) {
                throw new \Exception(trans('contact::contact.messages.data_invalid'));
            }

            $this->contact->update($contact, $params['contact']);
            if (isset($params['snc']) && $params['snc']) {
                return redirect()->route('admin.contact.edit', updateUrlParams([$id]))->with('success', trans('contact::contact.messages.updated_success'));
            }

            return redirect()->route('admin.contact.index', updateUrlParams())->with('success', trans('contact::contact.messages.updated_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.edit', updateUrlParams([$request->id]))->with('error', $e->getMessage());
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
            $contact = $this->contact->find($request->id);
            if (! $contact || (int) $contact->type !== Contact::TYPE_CONTACT) {
                throw new \Exception(trans('contact::contact.messages.data_invalid'));
            }
            $this->contact->deleteRecord($request);

            return redirect()->route('admin.contact.index', updateUrlParams())->with('success', trans('contact::contact.messages.deleted_success'));

        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Remove Selected / All resource from storage
     */
    public function massDelete(Request $request)
    {
        try {
            $this->contact->destroyScoped($request, ['type' => Contact::TYPE_CONTACT]);

            return redirect()->route('admin.contact.index', updateUrlParams())->with('success', trans('contact::contact.messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function view(Request $request)
    {
        try {
            $id = $request->id;
            $contact = $this->contact->find($id);
            if (! $contact || (int) $contact->type !== Contact::TYPE_CONTACT) {
                throw new \Exception(trans('core::core.messages.not_found'));
            }

            if ($contact->isUnread()) {
                $this->contact->markRead([$contact->id], true, (int) $this->getAuthUser()->id, Contact::TYPE_CONTACT);
                $contact->refresh();
            }

            return view('contact::backend.view', compact('contact'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.contact.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    /**
     * Mark the selected messages read or unread (`ids[]`, `read` = 1 or 2).
     */
    public function markRead(Request $request)
    {
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'read' => 'required|in:1,2']);

        $count = $this->contact->markRead(
            $request->input('ids'),
            (int) $request->input('read') === (int) config('core.yes'),
            (int) $this->getAuthUser()->id,
            Contact::TYPE_CONTACT
        );

        if ($request->expectsJson()) {
            return response()->json(['type' => 'success', 'count' => $count, 'message' => trans('contact::contact.messages.marked_read')]);
        }

        return redirect()->route('admin.contact.index', updateUrlParams())->with('success', trans('contact::contact.messages.marked_read'));
    }
}
