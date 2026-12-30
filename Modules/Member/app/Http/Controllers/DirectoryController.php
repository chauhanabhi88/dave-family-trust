<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Contracts\LoginGate;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberSettings;

/**
 * The public member directory. Only approved, active members appear, and a date of birth is
 * never sent to the page: only the age is. Contact details and marital status reach the page only
 * for a signed-in member.
 */
class DirectoryController extends FrontendController
{
    public function __construct(private MemberSettings $settings)
    {
        parent::__construct();
    }

    public function index(Request $request): View
    {
        $sort = $request->query('sort') === 'name_desc' ? 'name_desc' : 'name_asc';
        $direction = $sort === 'name_desc' ? 'desc' : 'asc';

        $members = MemberProfile::query()
            ->listed()
            ->join('customer', 'customer.id', '=', 'member_profile.customer_id')
            ->select('member_profile.*')
            ->with('customer')
            ->orderBy('customer.first_name', $direction)
            ->orderBy('customer.last_name', $direction)
            ->paginate($this->settings->directoryPerPage())
            ->withQueryString();

        return view('member::frontend.directory.index', [
            'members' => $members,
            'sort' => $sort,
            'defaultAvatar' => $this->settings->defaultAvatarUrl(),
        ]);
    }

    public function show(string $slug, LoginGate $gate): Response
    {
        $profile = MemberProfile::query()
            ->listed()
            ->where('slug', $slug)
            ->with(['customer', 'family'])
            ->firstOrFail();

        $member = auth('customer')->user();
        $isMember = $member !== null && $gate->allows($member);

        $response = response()->view('member::frontend.directory.show', [
            'profile' => $profile,
            'defaultAvatar' => $this->settings->defaultAvatarUrl(),
            'isMember' => $isMember,
            'contact' => $isMember ? $this->contactDetails($profile) : [],
        ]);

        // A page holding contact details must not be kept by a browser or proxy.
        if ($isMember) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * The filled-in contact details. An imported member without an email has a placeholder
     * address, which is not one anyone can write to.
     *
     * @return array<string, string>
     */
    private function contactDetails(MemberProfile $profile): array
    {
        $email = (string) $profile->customer->email;

        return array_filter([
            'contact_number' => (string) $profile->customer->contact_number,
            'alternate_mobile' => (string) $profile->alternate_mobile,
            'email' => str_ends_with($email, config('member.placeholder_email_suffix')) ? '' : $email,
            'home_address' => (string) $profile->home_address,
            'business_phone' => (string) $profile->business_phone,
            'business_address' => (string) $profile->business_address,
        ], fn (string $value) => $value !== '');
    }
}
