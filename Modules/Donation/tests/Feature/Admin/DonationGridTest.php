<?php

use Maatwebsite\Excel\Facades\Excel;
use Modules\Donation\Database\Seeders\DonationColumnSeeder;
use Modules\Donation\Database\Seeders\DonationMenuSeeder;
use Modules\Donation\Repositories\DonationRepository;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    actingAsAdmin();
    $this->seed([DonationMenuSeeder::class, DonationColumnSeeder::class]);

    storedDonation(['donor_name' => 'Waiting Wala', 'amount' => 1000]);
    storedDonation(['donor_name' => 'Verified Ben', 'amount' => 5000], 'verified');
    storedDonation(['donor_name' => 'Rejected Bhai'], 'rejected');
});

it('opens on the donations awaiting verification', function () {
    $this->get(route('admin.donation.index'))
        ->assertOk()
        ->assertSee('Waiting Wala')
        ->assertDontSee('Verified Ben')
        ->assertSee('backend/donation/export?format=csv', false)
        ->assertSee('₹5,000.00');
});

it('shows labels and never a raw translation key', function () {
    $donation = storedDonation(['donor_name' => 'Label Lal', 'consent_show_name' => config('core.yes')]);

    foreach ([route('admin.donation.index'), route('admin.donation.view', $donation->id), route('admin.donor_story.create')] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('core::core.')
            ->assertDontSee('donation::');
    }
});

it('shows every status through the All Donations link', function () {
    $this->get(route('admin.donation.all'))->assertRedirect(route('admin.donation.index', ['status' => 'all']));

    $this->get(route('admin.donation.index', ['status' => 'all']))->assertSee('Waiting Wala')->assertSee('Verified Ben')->assertSee('Rejected Bhai');
});

it('filters and remembers the filter', function () {
    $html = $this->post(route('admin.donation.filters'), ['status' => 'all', 'donor_name' => 'Verified'])->assertOk()->json('content.html');

    expect($html)->toContain('Verified Ben')->not->toContain('Waiting Wala');
    $this->get(route('admin.donation.index').'?page=1')->assertSee('Verified Ben')->assertDontSee('Rejected Bhai');
});

it('goes back to the donations awaiting verification on a plain visit, keeping the other filters', function () {
    storedDonation(['donor_name' => 'Waiting Vera']);
    $this->post(route('admin.donation.filters'), ['status' => 'all', 'donor_name' => 'Ve'])->assertOk();

    $this->get(route('admin.donation.index'))->assertSee('Waiting Vera')->assertDontSee('Verified Ben')->assertDontSee('Waiting Wala');
});

it('totals the verified donations of the filter', function () {
    $totals = app(DonationRepository::class)->totalsFor(request()->merge(['status' => 'all']));

    expect($totals)->toBe(['verified_count' => 1, 'verified_amount' => 5000.0, 'pending_count' => 1]);
});

it('flags possible duplicates', function () {
    $first = storedDonation(['donor_phone' => '9000000001', 'amount' => 700]);
    storedDonation(['donor_phone' => '9000000001', 'amount' => 700]);

    $rows = app(DonationRepository::class)->pagination(request())->keyBy('id');

    expect((int) $rows[$first->id]->duplicate_count)->toBe(1);
});

it('exports to Excel and CSV', function (string $format) {
    Excel::fake();

    $this->get(route('admin.donation.export', ['status' => 'all', 'format' => $format]));

    Excel::assertDownloaded('donations-'.now()->format('Y-m-d').'.'.$format, fn ($export) => count($export->array()) === 3);
})->with(['xlsx', 'csv']);

it('never writes a donor value as a formula', function () {
    storedDonation(['donor_name' => '=HYPERLINK("http://evil")']);

    $csv = $this->get(route('admin.donation.export', ['status' => 'all', 'format' => 'csv']))->assertOk()->baseResponse->getFile()->getContent();

    expect($csv)->toContain('\'=HYPERLINK');
});
