<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Member\Http\Requests\AccountProfileRequest;
use Modules\Member\Http\Requests\FamilyMemberRequest;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\ChangeRequestService;
use Modules\Member\Services\MemberRegistrar;
use Modules\Member\Services\MemberSettings;
use Modules\Member\Services\ProfileSnapshot;
use Modules\Member\Support\LocationOptions;
use Modules\Member\Support\ProfileRules;

/**
 * "My Account". Nothing here changes public data: every save goes to the approval queue.
 * The signed-in member's own profile is the only one these actions can reach.
 */
class AccountController extends FrontendController
{
    public function __construct(
        private ChangeRequestService $changes,
        private ProfileSnapshot $snapshot,
        private MemberSettings $settings,
        private MemberRegistrar $registrar,
    ) {
        parent::__construct();
    }

    public function index(): View
    {
        $profile = $this->profile();
        $pending = $profile->pendingRequest();
        $last = $profile->changeRequests()->latest('id')->first();

        return view('member::frontend.account.index', [
            'profile' => $profile,
            'pending' => $pending,
            'rejected' => ! $pending && $last && $last->status === config('member.change_request.status.rejected') ? $last : null,
        ]);
    }

    public function editProfile(LocationOptions $locations): View
    {
        $profile = $this->profile();
        $pending = $profile->pendingRequest();

        return view('member::frontend.account.profile', [
            'profile' => $profile,
            'pending' => $pending,
            'values' => $this->snapshot->proposed($profile, $pending),
            'photoUrl' => $this->snapshot->proposedPhotoUrl($profile, $pending),
            'countries' => $locations->countries(),
            'states' => $locations->statesByCountry(),
        ]);
    }

    public function updateProfile(AccountProfileRequest $request): RedirectResponse
    {
        $staged = $this->changes->stageProfile(
            $this->profile(),
            ProfileRules::values($request->validated()),
            $request->file('photo'),
            $request->boolean('remove_photo'),
        );

        return redirect()->route('member.account.index', updateUrlParams())
            ->with('success', trans('member::frontend.messages.'.($staged ? 'submitted' : 'no_changes')));
    }

    public function family(): View
    {
        $profile = $this->profile();
        $pending = $profile->pendingRequest();

        return view('member::frontend.account.family', [
            'pending' => $pending,
            'family' => $this->snapshot->proposedFamily($profile, $pending),
            'limit' => $this->settings->maxFamilyMembers(),
        ]);
    }

    public function storeFamily(FamilyMemberRequest $request): RedirectResponse
    {
        $profile = $this->profile();
        $family = $this->snapshot->proposedFamily($profile, $profile->pendingRequest());

        if (count($family) >= $this->settings->maxFamilyMembers()) {
            return $this->toFamily('error', trans('member::frontend.messages.family_limit', ['max' => $this->settings->maxFamilyMembers()]));
        }

        $this->changes->stageFamily($profile, null, $this->familyData($request), $request->file('photo'));

        return $this->toFamily('success', trans('member::frontend.messages.submitted'));
    }

    public function updateFamily(FamilyMemberRequest $request, string $key): RedirectResponse
    {
        $saved = $this->changes->stageFamily(
            $this->profile(),
            $key,
            $this->familyData($request),
            $request->file('photo'),
            $request->boolean('remove_photo'),
        );

        return $this->toFamily('success', trans('member::frontend.messages.'.($saved ? 'submitted' : 'no_changes')));
    }

    public function destroyFamily(string $key): RedirectResponse
    {
        $saved = $this->changes->removeFamily($this->profile(), $key);

        return $this->toFamily('success', trans('member::frontend.messages.'.($saved ? 'submitted' : 'no_changes')));
    }

    /**
     * @return array<string, mixed>
     */
    private function familyData(FamilyMemberRequest $request): array
    {
        return $request->safe()->only(['name', 'relationship', 'date_of_birth']);
    }

    private function toFamily(string $type, string $message): RedirectResponse
    {
        return redirect()->route('member.account.family', updateUrlParams())->with($type, $message);
    }

    private function profile(): MemberProfile
    {
        $customer = Auth::guard('customer')->user();
        $profile = MemberProfile::where('customer_id', $customer->id)->first();

        // An account enabled outside the member workflow gets its profile on first use.
        return $profile ? $profile->setRelation('customer', $customer) : $this->registrar->approved($customer);
    }
}
