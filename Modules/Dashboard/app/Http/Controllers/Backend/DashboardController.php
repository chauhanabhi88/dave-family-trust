<?php

namespace Modules\Dashboard\Http\Controllers\Backend;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Dashboard\Services\DashboardStatsService;

class DashboardController extends BackendController
{
    /**
     * @var DashboardStatsService
     */
    private $stats;

    public function __construct(DashboardStatsService $stats)
    {
        parent::__construct();
        $this->stats = $stats;
        $this->getAssetManager()->addAssets([
            'modules/dashboard/css/backend/dashboard.css',
            'modules/theme/backend/staradmin/vendors/chart.js/Chart.min.js',
            'modules/dashboard/js/backend/dashboard.js',
        ]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        try {
            return view('dashboard::backend.index', $this->dashboardData());
        } catch (\Throwable $e) {
            report($e);

            return view('dashboard::backend.index', $this->emptyData())->with('error', $e->getMessage());
        }
    }

    /**
     * Only what the signed-in admin may open is read and shown: a content editor sees no member
     * or money figures.
     *
     * @return array<string, mixed>
     */
    private function dashboardData(): array
    {
        $can = fn (string $ability) => (bool) Auth::user()?->can($ability);
        $enquiries = $this->stats->getEnquiryCounts();

        $monthlyTrend = $this->stats->getMonthlyTrend();
        $monthlyTrend['datasets'] = array_values(array_filter(
            $monthlyTrend['datasets'],
            fn (array $set) => ! isset($set['permission']) || $can($set['permission'])
        ));

        return [
            'statCards' => array_values(array_filter($this->stats->getStatCards(), fn (array $card) => $can($card['route']))),
            'monthlyTrend' => $monthlyTrend,
            'contentStatus' => $this->stats->getContentStatus(),
            'recentContacts' => $can('admin.contact.index') ? $this->stats->getRecentContacts() : null,
            'recentCustomers' => $can('admin.member.index') || $can('admin.customer.index') ? $this->stats->getRecentCustomers() : null,
            'approvals' => $can('admin.member_change.index') ? $this->stats->getApprovalCounts() : null,
            'contactsUnread' => $can('admin.contact.index') ? ($enquiries['contacts_unread'] ?? null) : null,
            'suggestionsUnread' => $can('admin.suggestion.index') ? ($enquiries['suggestions_unread'] ?? null) : null,
            'newRegistrations' => $can('admin.member.index') ? $this->stats->getNewRegistrations() : null,
            'pendingDonations' => $can('admin.donation.verify') ? $this->stats->getPendingDonationCount() : null,
            'donationFigures' => $can('admin.donation.index') ? $this->stats->getDonationFigures() : null,
            'latestSubmissions' => $can('admin.donation.verify') ? $this->stats->getLatestSubmissions() : null,
            'recentDonations' => $can('admin.donation.index') ? $this->stats->getRecentDonations() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'statCards' => [],
            'monthlyTrend' => ['labels' => [], 'datasets' => []],
            'contentStatus' => ['labels' => [], 'data' => [], 'colors' => [], 'total' => 0],
            'recentContacts' => null,
            'recentCustomers' => null,
            'approvals' => null,
            'contactsUnread' => null,
            'suggestionsUnread' => null,
            'newRegistrations' => null,
            'pendingDonations' => null,
            'donationFigures' => null,
            'latestSubmissions' => null,
            'recentDonations' => null,
        ];
    }

    public function clearCache()
    {
        try {
            \Artisan::call('cache:clear');
            $this->stats->forget();

            return redirect()->back()->with('success', trans('dashboard::dashboard.messages.cache_clear_successfully'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
