<?php

use Modules\Donation\Models\Donation;

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('shows published donors on the home page, featured first', function () {
    publishedStory(['donor_name' => 'Plain Donor']);
    publishedStory(['donor_name' => 'Featured Donor', 'is_featured' => config('core.yes')]);
    publishedStory(['donor_name' => 'Hidden Donor', 'status' => config('core.disabled')]);
    publishedStory(['donor_name' => 'Silent Donor', 'consent_confirmed' => config('core.no')]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Our donors')
        ->assertSeeInOrder(['Featured Donor', 'Plain Donor'])
        ->assertDontSee('Hidden Donor')
        ->assertDontSee('Silent Donor')
        ->assertSee(route('donation.donors'));
});

it('shows the amount only when it was agreed', function () {
    publishedStory(['amount' => 5000, 'show_amount' => config('core.yes')]);
    publishedStory(['amount' => 7000, 'show_amount' => config('core.no')]);

    $this->get(route('donation.donors'))->assertOk()->assertSee('₹5,000')->assertDontSee('₹7,000');
});

it('never shows the amount of a donation whose donor did not agree', function () {
    $donation = Donation::factory()->verified()->withConsent()->create(['amount' => 7000]);

    publishedStory(['source' => config('donation.story_sources.website'), 'donation_id' => $donation->id, 'amount' => 7000, 'show_amount' => config('core.yes')]);

    $this->get(route('donation.donors'))->assertOk()->assertDontSee('₹7,000');
});

it('invites donations while there is no story', function () {
    $this->get('/')->assertOk()->assertSee('Donors who agree are shown here.');
});

it('can be switched off', function () {
    publishedStory(['donor_name' => 'Plain Donor']);
    setModuleSettings('donation', ['donor_wall_enabled' => config('core.no')]);

    $this->get('/')->assertOk()->assertDontSee('Plain Donor');
    $this->get(route('donation.donors'))->assertNotFound();
});

it('can keep the home strip without the all-donors page', function () {
    publishedStory(['donor_name' => 'Plain Donor']);
    setModuleSettings('donation', ['donors_page_enabled' => config('core.no')]);

    $this->get('/')->assertOk()->assertSee('Plain Donor')->assertDontSee(route('donation.donors'));
    $this->get(route('donation.donors'))->assertNotFound();
});

it('pages the all-donors list by twelve', function () {
    foreach (range(1, 13) as $i) {
        publishedStory(['donor_name' => sprintf('Donor %02d', $i), 'sort_order' => $i]);
    }

    $this->get(route('donation.donors'))->assertSee('Donor 12')->assertDontSee('Donor 13');
    $this->get(route('donation.donors', ['page' => 2]))->assertSee('Donor 13');
});
