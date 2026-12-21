<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberSettings;

/**
 * The public member directory. Only approved, active members appear, and a date of birth is
 * never sent to the page: only the age is.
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

    public function show(string $slug): View
    {
        $profile = MemberProfile::query()
            ->listed()
            ->where('slug', $slug)
            ->with(['customer', 'family'])
            ->firstOrFail();

        return view('member::frontend.directory.show', [
            'profile' => $profile,
            'defaultAvatar' => $this->settings->defaultAvatarUrl(),
        ]);
    }
}
