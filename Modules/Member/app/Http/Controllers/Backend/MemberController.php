<?php

namespace Modules\Member\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Http\Requests\AdminMemberRequest;
use Modules\Member\Jobs\SendPasswordSetupLinks;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Repositories\MemberProfileRepository;
use Modules\Member\Services\AdminMemberService;
use Modules\Member\Services\MemberActivity;
use Modules\Member\Support\LocationOptions;

class MemberController extends BackendController
{
    public function __construct(
        private MemberProfileRepository $members,
        private AdminMemberService $service,
        private MemberActivity $activity,
        private CustomerRepository $customers,
    ) {
        parent::__construct();
    }

    public function index(Request $request)
    {
        try {
            applyLinkedFilters($request, config('member.member_profile.name'), ['registered_from', 'registered_to']);

            return view('member::backend.member.index', $this->gridData($request));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function filters(Request $request): JsonResponse
    {
        try {
            setFilterSession(config('member.member_profile.name'), $request);
            $content = view('member::backend.member.partials.grid', $this->gridData($request));

            return response()->json([
                'type' => 'success',
                'content' => ['element' => 'collection', 'html' => $content->__toString()],
                'message' => $request->get('message'),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function view(Request $request)
    {
        $profile = $this->find($request->id);
        $profile->load(['family', 'changeRequests' => fn ($query) => $query->with('reviewer')->latest('id')]);

        return view('member::backend.member.view', [
            'profile' => $profile,
            'customer' => $profile->customer,
            'lastLogin' => DB::table('customer_login_log')
                ->where('customer_id', $profile->customer_id)
                ->where('action', config('customer.customerLoginLogArr.login.action'))
                ->max('created_at'),
        ]);
    }

    public function create(LocationOptions $locations)
    {
        return view('member::backend.member.create', $this->formData(null, $locations));
    }

    public function store(AdminMemberRequest $request): RedirectResponse
    {
        try {
            $member = $request->validated('member');

            if (Customer::withTrashed()->where('email', $member['email'])->exists()) {
                return back()->withInput()->with('error', trans('member::member.messages.email_taken'));
            }

            $profile = $this->service->create($member, $request->validated('family') ?? [], $request->file('member.photo'), $this->familyPhotos($request), (int) $request->user()->id);
            $this->customers->flushCache(config('customer.cache.name'));

            if ($request->boolean('send_password_link')) {
                SendPasswordSetupLinks::dispatch([$member['email']]);
            }

            return $this->saved($request, $profile, 'created_success');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request, LocationOptions $locations)
    {
        $profile = $this->find($request->id);
        $profile->load('family');

        return view('member::backend.member.edit', $this->formData($profile, $locations));
    }

    public function update(AdminMemberRequest $request): RedirectResponse
    {
        $profile = $this->find($request->id);

        try {
            $this->service->update(
                $profile,
                $request->validated('member'),
                $request->validated('family') ?? [],
                $request->file('member.photo'),
                $this->familyPhotos($request),
                $request->boolean('supersede'),
                (int) $request->user()->id,
            );
            $this->customers->flushCache(config('customer.cache.name'));

            return $this->saved($request, $profile, 'updated_success');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Activate or deactivate an approved member. Registrations are decided in the approval queue.
     */
    public function updateStatus(Request $request)
    {
        $profile = $this->find($request->get('id'));

        if (! $profile->approved_at) {
            return response()->json(['type' => 'error', 'message' => trans('member::member.messages.status_blocked')], 422);
        }

        $status = $request->get('status') == config('core.enabled') ? config('core.enabled') : config('core.disabled');
        $profile->customer->forceFill(['status' => $status])->save();
        $this->customers->flushCache(config('customer.cache.name'));
        $this->activity->log((int) $request->user()->id, 'edited', ($status == config('core.enabled') ? 'Activated' : 'Deactivated').' member #'.$profile->customer_id);

        $gridRequest = new Request;
        $gridRequest->merge([
            'active_menu_id' => $request->get('active_menu_id'),
            'message' => trans('core::core.messages.status_change_success'),
        ]);

        return $this->filters($gridRequest);
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $customer = $this->find($request->id)->customer;

        if ($customer->email_verified_at) {
            return back()->with('error', trans('member::member.messages.already_verified'));
        }

        try {
            Mail::send(new CustomerEmailVerifyMail($customer));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', trans('member::member.messages.verification_sent'));
    }

    public function delete(Request $request): RedirectResponse
    {
        $this->remove($this->find($request->id), (int) $request->user()->id);

        return redirect()->route('admin.member.index', updateUrlParams())->with('success', trans('member::member.messages.deleted_success'));
    }

    public function massDelete(Request $request): RedirectResponse
    {
        $ids = array_filter(explode(',', (string) $request->get($request->get('selectAll') ? 'idsNotToDelete' : 'idsToDelete')));

        $query = $request->get('selectAll')
            ? $this->members->filter($request)->whereNotIn('member_profile.id', $ids)
            : $this->members->getModel()->newQuery()->whereIn('member_profile.id', $ids);

        foreach ($query->with('customer')->get() as $profile) {
            if ($profile->customer) {
                $this->remove($profile, (int) $request->user()->id);
            }
        }

        return redirect()->route('admin.member.index', updateUrlParams())->with('success', trans('member::member.messages.deleted_success'));
    }

    public function export(Request $request)
    {
        $csv = $request->query('format') === 'csv';
        $profiles = $this->members->filter($request)->with(['customer', 'family'])->orderBy('member_profile.id')->get();

        return Excel::download(
            new MembersExport($profiles, $csv),
            'members-'.now()->format('Y-m-d').($csv ? '.csv' : '.xlsx'),
            $csv ? ExcelFormat::CSV : ExcelFormat::XLSX,
        );
    }

    /**
     * Soft delete of the account: the member can be restored from "Deleted Members".
     */
    private function remove(MemberProfile $profile, int $adminId): void
    {
        $customer = $profile->customer;
        $customer->delete();
        $this->customers->flushCache(config('customer.cache.name'));
        $this->customers->flushCache(config('customer.cache.deleted_customer_name'));
        $this->activity->log($adminId, 'deleted', 'Deleted member #'.$customer->id);
    }

    private function find(mixed $id): MemberProfile
    {
        $profile = MemberProfile::with('customer')->findOrFail($id);
        abort_unless($profile->customer, 404);

        return $profile;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function familyPhotos(Request $request): array
    {
        return array_filter(array_map(fn (array $row) => $row['photo'] ?? null, $request->file('family') ?? []));
    }

    private function saved(Request $request, MemberProfile $profile, string $message): RedirectResponse
    {
        $route = $request->input('snc') ? 'admin.member.edit' : 'admin.member.index';
        $params = $request->input('snc') ? [$profile->id] : [];

        return redirect()->route($route, updateUrlParams($params))->with('success', trans('member::member.messages.'.$message));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?MemberProfile $profile, LocationOptions $locations): array
    {
        return [
            'profile' => $profile,
            'customer' => $profile?->customer,
            'countries' => $locations->countries(),
            'states' => $locations->statesByCountry(),
            'hasPending' => (bool) $profile?->pendingRequest(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function gridData(Request $request): array
    {
        if (function_exists('getPerPageForModule')) {
            $request->merge(['per_page' => getPerPageForModule(config('member.member_profile.name'), $request->get('per_page'))]);
        }
        $activeMenuId = getActiveMenuId($request, 'admin.member.index');

        return [
            'request' => $request,
            'collection' => $this->members->pagination($request),
            'filters' => $this->members->getFilters($request),
            'columns' => getColumnObject()->getColumns($activeMenuId),
            'activeMenuId' => $activeMenuId,
        ];
    }
}
