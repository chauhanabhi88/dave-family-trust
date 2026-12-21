<?php

namespace Modules\Member\Http\Controllers\Backend;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Member\Actions\ApproveChangeRequest;
use Modules\Member\Actions\RejectChangeRequest;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Repositories\MemberChangeRequestRepository;
use Modules\Member\Services\MemberPhotos;
use Modules\Member\Services\ProfileSnapshot;

/**
 * The approval queue: registrations and member-side changes waiting for a decision.
 */
class MemberChangeController extends BackendController
{
    public function __construct(private MemberChangeRequestRepository $requests)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        try {
            applyLinkedFilters($request, config('member.member_change.name'), ['status', 'type']);

            return view('member::backend.member_change.index', $this->gridData($request));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function filters(Request $request): JsonResponse
    {
        try {
            setFilterSession(config('member.member_change.name'), $request);
            $content = view('member::backend.member_change.partials.grid', $this->gridData($request));

            return response()->json([
                'type' => 'success',
                'content' => ['element' => 'collection', 'html' => $content->__toString()],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function review(Request $request, ProfileSnapshot $snapshot, MemberPhotos $photos)
    {
        $change = MemberChangeRequest::with(['profile.customer', 'profile.family', 'reviewer'])->findOrFail($request->id);
        $profile = $change->profile;
        abort_unless($profile->customer, 404);

        $photo = $change->payload['profile']['photo'] ?? null;
        $members = $profile->family->keyBy('id');

        return view('member::backend.member_change.review', [
            'change' => $change,
            'profile' => $profile,
            'customer' => $profile->customer,
            'rows' => $snapshot->diff($profile, $change),
            'newPhoto' => is_array($photo) ? $photos->url($photo['path']) : null,
            'removesPhoto' => $photo === 'remove',
            'family' => collect($change->payload['family'] ?? [])->map(fn (array $entry) => [
                'action' => $entry['_action'],
                'current' => $entry['id'] ? $members->get($entry['id']) : null,
                'proposed' => $entry,
                'photo' => is_array($entry['photo'] ?? null) ? $photos->url($entry['photo']['thumb']) : null,
            ]),
        ]);
    }

    public function approve(Request $request, ApproveChangeRequest $approve): RedirectResponse
    {
        $change = MemberChangeRequest::findOrFail($request->id);

        try {
            $approve($change, (int) $request->user()->id, $request->boolean('verified_override'));
        } catch (DomainException $e) {
            return back()->with('error', trans('member::member_change.messages.'.$e->getMessage()));
        }

        return redirect()->route('admin.member_change.index', updateUrlParams())->with('success', trans('member::member_change.messages.approved'));
    }

    public function reject(Request $request, RejectChangeRequest $reject): RedirectResponse
    {
        $validated = $request->validate(['note' => ['required', 'string', 'max:1000']], [], ['note' => mb_strtolower(trans('member::member_change.labels.note'))]);
        $change = MemberChangeRequest::findOrFail($request->id);

        try {
            $reject($change, (int) $request->user()->id, strip_tags($validated['note']));
        } catch (DomainException $e) {
            return back()->with('error', trans('member::member_change.messages.'.$e->getMessage()));
        }

        return redirect()->route('admin.member_change.index', updateUrlParams())->with('success', trans('member::member_change.messages.rejected'));
    }

    /**
     * @return array<string, mixed>
     */
    private function gridData(Request $request): array
    {
        if (function_exists('getPerPageForModule')) {
            $request->merge(['per_page' => getPerPageForModule(config('member.member_change.name'), $request->get('per_page'))]);
        }
        $activeMenuId = getActiveMenuId($request, 'admin.member_change.index');

        return [
            'request' => $request,
            'collection' => $this->requests->pagination($request),
            'filters' => $this->requests->getFilters($request),
            'columns' => getColumnObject()->getColumns($activeMenuId),
            'activeMenuId' => $activeMenuId,
            'pendingCounts' => $this->requests->countPendingByType(),
        ];
    }
}
