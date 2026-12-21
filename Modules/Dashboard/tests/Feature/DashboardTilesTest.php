<?php

use Illuminate\Support\Facades\Cache;
use Modules\Column\Models\Column;
use Modules\Contact\Database\Seeders\ContactColumnSeeder;
use Modules\Contact\Database\Seeders\ContactMenuSeeder;
use Modules\Contact\Models\Contact;
use Modules\Customer\Models\Customer;
use Modules\Dashboard\Services\DashboardStatsService;
use Modules\Donation\Actions\VerifyDonation;
use Modules\Donation\Database\Seeders\DonationColumnSeeder;
use Modules\Donation\Database\Seeders\DonationMenuSeeder;
use Modules\Donation\Models\Donation;
use Modules\Member\Database\Seeders\MemberColumnSeeder;
use Modules\Member\Database\Seeders\MemberMenuSeeder;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;
use Modules\Menu\Models\Menu;

require_once __DIR__.'/../../../Donation/tests/support.php';

beforeEach(function () {
    approvedPaymentDetails();
    $this->admin = actingAsAdmin();
    $this->seed([
        DonationMenuSeeder::class, DonationColumnSeeder::class,
        ContactMenuSeeder::class, ContactColumnSeeder::class,
        MemberMenuSeeder::class, MemberColumnSeeder::class,
    ]);
    Cache::flush();
});

/**
 * The page's data, so figures are asserted as numbers rather than searched for in the HTML.
 */
function dashboard(): array
{
    return test()->get(route('admin.dashboard.index'))->assertOk()->original->getData();
}

it('counts what is waiting for approval and changes straight after a decision', function () {
    $verified = MemberChangeRequest::factory()->registration()->create();
    $verified->profile->customer->forceFill(['email_verified_at' => now()])->save();
    $unverified = MemberChangeRequest::factory()->registration()->create();
    $unverified->profile->customer->forceFill(['email_verified_at' => null])->save();
    MemberChangeRequest::factory()->update()->create();

    expect(dashboard()['approvals'])->toBe(['registrations' => 2, 'registrations_unverified' => 1, 'updates' => 1]);

    $unverified->forceFill(['status' => config('member.change_request.status.approved')])->save();

    expect(dashboard()['approvals'])->toBe(['registrations' => 1, 'registrations_unverified' => 0, 'updates' => 1]);
});

it('counts unread enquiries and suggestions apart and labels them in the recent list', function () {
    Contact::factory()->count(2)->create();
    Contact::factory()->read()->create();
    Contact::factory()->suggestion()->create(['name' => 'Suggesting Soni']);

    $data = dashboard();

    expect($data['contactsUnread'])->toBe(2)->and($data['suggestionsUnread'])->toBe(1);
    $this->get(route('admin.dashboard.index'))
        ->assertSee('Suggesting Soni')
        ->assertSee('badge-info', false)
        ->assertSee('Unread');
});

it('counts members who registered in the last 30 days', function () {
    MemberProfile::factory()->create(['customer_id' => Customer::factory()->create(['created_at' => now()->subDays(5)])->id]);
    MemberProfile::factory()->create(['customer_id' => Customer::factory()->create(['created_at' => now()->subDays(40)])->id]);

    expect(dashboard()['newRegistrations'])->toBe(1);
});

it('totals verified donations for today, this month and the financial year of the payment', function () {
    $this->travelTo('2026-04-10 12:00:00');

    storedDonation(['amount' => 100, 'payment_date' => '2026-04-09'], 'verified');
    storedDonation(['amount' => 200, 'payment_date' => '2026-04-02', 'verified_at' => '2026-04-02 10:00:00'], 'verified');
    // Paid in the financial year that ended on 31 March, verified today.
    storedDonation(['amount' => 400, 'payment_date' => '2026-03-31'], 'verified');
    storedDonation(['amount' => 800], 'pending');
    storedDonation(['amount' => 1600], 'rejected');
    storedDonation(['amount' => 3200, 'status' => config('donation.status.refunded'), 'verified_at' => now()]);

    $figures = app(DashboardStatsService::class)->getDonationFigures();

    expect($figures['today'])->toBe(['count' => 2, 'amount' => 500.0])
        ->and($figures['month'])->toBe(['count' => 3, 'amount' => 700.0])
        ->and($figures['year'])->toBe(['count' => 2, 'amount' => 300.0]);
});

it('lists the newest submissions oldest first and drops one as soon as it is verified', function () {
    $first = storedDonation(['donor_name' => 'First Farida', 'amount' => 1001]);
    storedDonation(['donor_name' => 'Second Suresh']);
    storedDonation(['donor_name' => 'Third Tara']);

    $data = dashboard();

    expect($data['pendingDonations'])->toBe(3)
        ->and($data['latestSubmissions']->pluck('donor_name')->all())->toBe(['First Farida', 'Second Suresh', 'Third Tara']);

    app(VerifyDonation::class)($first, $this->admin, '412345678901');
    $data = dashboard();

    expect($data['pendingDonations'])->toBe(2)
        ->and($data['latestSubmissions']->pluck('donor_name')->all())->toBe(['Second Suresh', 'Third Tara'])
        ->and($data['donationFigures']['today']['amount'])->toBe(1001.0)
        ->and($data['recentDonations']->pluck('donor_name')->all())->toBe(['First Farida']);

    $this->get(route('admin.dashboard.index'))->assertSee(Donation::find($first->id)->receipt_no);
});

it('links each tile to the list behind its number', function () {
    storedDonation(['donor_name' => 'Waiting Wala']);
    storedDonation(['donor_name' => 'Today Tina'], 'verified');
    storedDonation(['donor_name' => 'Old Omar', 'verified_at' => now()->subMonths(2)], 'verified');
    Contact::factory()->create(['name' => 'Unread Uma']);
    Contact::factory()->read()->create(['name' => 'Read Raju']);
    // The name column comes with the base install, which a test database does not have.
    $menuId = Menu::where('link', 'admin.contact.index')->value('id');
    Column::create(['code' => 'name', 'menu_id' => $menuId, 'name' => 'name', 'description' => 'name', 'sort_order' => 1, 'is_default' => 1, 'is_sortable' => 1]);

    $format = config('core.encrypt.php_datepicker_format');
    $today = now(config('donation.timezone'))->format($format);

    // A filter remembered from earlier work must not narrow what the tile promised.
    $this->post(route('admin.donation.filters'), ['status' => 'all', 'donor_name' => 'Nobody']);

    $this->get(route('admin.donation.index').'?status=2&verified_from='.$today.'&verified_to='.$today)
        ->assertSee('Today Tina')->assertDontSee('Old Omar')->assertDontSee('Waiting Wala');
    $this->get(route('admin.contact.index').'?is_read=2')->assertSee('Unread Uma')->assertDontSee('Read Raju');
});

it('opens the linked member lists', function () {
    $request = MemberChangeRequest::factory()->registration()->create();
    $update = MemberChangeRequest::factory()->update()->create();
    $old = MemberProfile::factory()->create(['customer_id' => Customer::factory()->create(['first_name' => 'Oldmember', 'created_at' => now()->subDays(60)])->id]);

    $this->get(route('admin.member_change.index').'?status='.config('member.change_request.status.pending').'&type='.config('member.change_request.type.registration'))
        ->assertOk()
        ->assertSee($request->profile->customer->first_name)
        ->assertDontSee($update->profile->customer->email);

    $from = today()->subDays(30)->format(config('core.encrypt.php_datepicker_format'));
    $this->get(route('admin.member.index').'?registered_from='.$from)->assertOk()->assertDontSee($old->customer->email);
});

it('still renders when the Donation module is off', function () {
    app()->bind(DashboardStatsService::class, fn () => new class extends DashboardStatsService
    {
        protected function isModuleEnabled($name)
        {
            return $name !== 'Donation' && parent::isModuleEnabled($name);
        }
    });

    $data = dashboard();

    expect($data['pendingDonations'])->toBeNull()
        ->and($data['donationFigures'])->toBeNull()
        ->and($data['recentDonations'])->toBeNull();
    $this->get(route('admin.dashboard.index'))->assertDontSee('Donations verified today');
});

it('counts today from midnight in India, not from midnight UTC', function () {
    // 01:00 on 22 December in India is still 21 December in UTC.
    $this->travelTo('2026-12-21 19:30:00');
    Contact::factory()->create(['created_at' => '2026-12-21 19:00:00']); // 00:30 today in India
    Contact::factory()->create(['created_at' => '2026-12-21 18:00:00']); // 23:30 yesterday in India
    Cache::flush();

    $card = collect(app(DashboardStatsService::class)->getStatCards())->firstWhere('key', 'contacts');

    expect($card['today'])->toBe(1)->and($card['count'])->toBe(2);
});
