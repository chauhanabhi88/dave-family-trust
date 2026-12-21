<?php

namespace Modules\Contact\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Http\Controllers\BackendController;

/**
 * Suggestions sent from the home page. They live in the `contact` table with `type = 2` and are
 * read-only in the admin: view, mark read, export and delete.
 */
class SuggestionController extends BackendController
{
    private const SCOPE = ['type' => Contact::TYPE_SUGGESTION];

    public function __construct(private ContactRepository $contact)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        try {
            applyLinkedFilters($request, config('contact.name'), ['is_read']);
            $request->merge(['per_page' => getPerPageForModule(config('contact.name'), $request->get('per_page'))]);
            $collection = $this->contact->pagination($request, self::SCOPE);
            $filters = $this->contact->getFilters($request);
            $activeMenuId = getActiveMenuId($request);
            $columns = getColumnObject()->getColumns($activeMenuId);

            return view('contact::backend.suggestion.index', compact('request', 'collection', 'columns', 'filters', 'activeMenuId'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function filters(Request $request)
    {
        try {
            $request->merge(['per_page' => getPerPageForModule(config('contact.name'), $request->get('per_page'))]);
            setFilterSession(config('contact.name'), $request);
            $filters = $this->contact->getFilters($request);
            $collection = $this->contact->pagination($request, self::SCOPE);
            $activeMenuId = getActiveMenuId($request, 'admin.suggestion.index');
            $columns = getColumnObject()->getColumns($activeMenuId);

            $content = view('contact::backend.suggestion.partials.grid', compact('request', 'collection', 'columns', 'filters', 'activeMenuId'));

            return response()->json([
                'type' => 'success',
                'content' => ['element' => 'collection', 'html' => $content->__toString()],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function view(Request $request)
    {
        try {
            $suggestion = $this->contact->find($request->id);
            if (! $suggestion || (int) $suggestion->type !== Contact::TYPE_SUGGESTION) {
                throw new \Exception(trans('core::core.messages.not_found'));
            }

            if ($suggestion->isUnread()) {
                $this->contact->markRead([$suggestion->id], true, (int) $this->getAuthUser()->id, Contact::TYPE_SUGGESTION);
                $suggestion->refresh();
            }

            return view('contact::backend.suggestion.view', compact('suggestion'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function delete(Request $request)
    {
        try {
            $suggestion = $this->contact->find($request->id);
            if (! $suggestion || (int) $suggestion->type !== Contact::TYPE_SUGGESTION) {
                throw new \Exception(trans('core::core.messages.not_found'));
            }
            $this->contact->deleteRecord($request);

            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('success', trans('contact::suggestion.messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function massDelete(Request $request)
    {
        try {
            $this->contact->destroyScoped($request, self::SCOPE);

            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('success', trans('contact::suggestion.messages.deleted_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        try {
            $columns = ['name', 'email', 'contact_number', 'type', 'is_read', 'created_at', 'content'];

            return $this->contact->exportCsv($columns, $this->contact->export($request, self::SCOPE) ?: [], 'Suggestions');
        } catch (\Throwable $e) {
            return redirect()->route('admin.suggestion.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function markRead(Request $request)
    {
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'read' => 'required|in:1,2']);

        $count = $this->contact->markRead(
            $request->input('ids'),
            (int) $request->input('read') === (int) config('core.yes'),
            (int) $this->getAuthUser()->id,
            Contact::TYPE_SUGGESTION
        );

        if ($request->expectsJson()) {
            return response()->json(['type' => 'success', 'count' => $count, 'message' => trans('contact::suggestion.messages.marked_read')]);
        }

        return redirect()->route('admin.suggestion.index', updateUrlParams())->with('success', trans('contact::suggestion.messages.marked_read'));
    }
}
