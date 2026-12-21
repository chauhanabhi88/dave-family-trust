<?php

namespace Modules\Management\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Management\Repositories\PastChairmanRepository;
use Modules\Management\Repositories\TrusteeRepository;
use Modules\Website\Services\SiteMenu;

/**
 * The three public Management pages. Only enabled, not deleted rows are ever shown.
 */
class ManagementController extends Controller
{
    public function __construct(private SiteMenu $menu) {}

    public function pastChairmen(PastChairmanRepository $chairmen): View
    {
        return $this->people('past_chairmen', $chairmen->listEnabled());
    }

    public function trustees(TrusteeRepository $trustees): View
    {
        return $this->people('trustees', $trustees->listEnabled());
    }

    public function committee(CommitteeRepository $committees, string $slug): View
    {
        $committee = $committees->findEnabledBySlug($slug);
        abort_if($committee === null, 404);

        return view('management::frontend.committee', [
            'committee' => $committee,
            'quickLinks' => $this->menu->quickLinks(),
        ]);
    }

    /**
     * Past chairmen and trustees share one page layout.
     */
    private function people(string $key, iterable $people): View
    {
        return view('management::frontend.people', [
            'title' => trans('management::frontend.titles.'.$key),
            'description' => trans('management::frontend.descriptions.'.$key),
            'people' => collect($people),
            'quickLinks' => $this->menu->quickLinks(),
        ]);
    }
}
