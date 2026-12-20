<?php

namespace Modules\Pages\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\Banner\Repositories\BannerRepository;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Pages\Models\Pages;
use Modules\Pages\Repositories\PagesRepository;

class PageController extends FrontendController
{
    protected $page = null;

    protected $pageEntity = null;

    protected $bannerGroupRepo = null;

    protected $bannerRepository = null;

    /**
     * Modules\Pages\Http\Controllers\PageController
     *
     * @param  Modules\Pages\Repositories\PagesRepository  $page
     * @param  Modules\Pages\Models\Pages  $pageEntity
     * @param  Modules\Banner\Repositories\bannerGroupRepository  $pageEntity
     */
    public function __construct(PagesRepository $page, Pages $pageEntity, BannerGroupRepository $bannerGroupRepo, BannerRepository $bannerRepository, CustomerRepository $customer)
    {
        $this->page = $page;
        $this->pageEntity = $pageEntity;
        $this->bannerGroupRepo = $bannerGroupRepo;
        $this->bannerRepository = $bannerRepository;
        $this->member = $customer;
    }

    /**
     * Homepage action
     */
    public function index(Request $request)
    {
        try {
            $locale = $request->segment(1);
            $homePage = true;

            return view('pages::frontend.home', compact('homePage'));
        } catch (\Throwable $e) {
            return redirect()->route('homepage', updateUrlParams(['type' => config('core.route_type')]))->with('error', $e->getMessage());
        }
    }

    /**
     * A knowledge page (Gujarati text with an optional PDF), shown only while it is enabled.
     */
    public function knowledge(Request $request, string $slug)
    {
        $page = $this->enabledPage($slug);

        abort_unless($page && $page->isKnowledge(), 404);

        return view('pages::frontend.knowledge', compact('page'));
    }

    /**
     * General and policy pages. Knowledge pages move permanently to /knowledge/{slug}; anything
     * that is not an enabled page is a 404.
     */
    public function page(Request $request)
    {
        $page = $this->enabledPage((string) $request->slug);

        abort_unless($page, 404);

        if ($page->isKnowledge()) {
            return redirect()->route('pages.knowledge', ['slug' => $page->slug], 301);
        }

        return view('pages::frontend.index', compact('page'));
    }

    protected function enabledPage(string $slug): ?Pages
    {
        if ($slug === '') {
            return null;
        }

        return $this->pageEntity->newQuery()->enabled()->where('slug', $slug)->with('translations')->first();
    }

    public function wrongLangHome(Request $request)
    {
        return view('pages::frontend.wronglanghome');
    }
}
