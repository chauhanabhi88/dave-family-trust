<?php

use Illuminate\Support\Facades\Cache;
use Modules\Role\Database\Seeders\TrustRolesSeeder;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

require_once __DIR__.'/../../../Donation/tests/support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Cache::flush();
    $this->seed(TrustRolesSeeder::class);
    storedDonation(['donor_name' => 'Secret Sevak']);
    storedDonation(['donor_name' => 'Hidden Hitesh'], 'verified');
});

function signInWithRole(string $slug): void
{
    test()->actingAs(User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]));
}

it('shows a committee editor no donation or member figures', function () {
    signInWithRole('committee_editor');

    $response = $this->get(route('admin.dashboard.index'))->assertOk()
        ->assertDontSee('Donations verified today')
        ->assertDontSee('Donations awaiting verification')
        ->assertDontSee('Secret Sevak')
        ->assertDontSee('Hidden Hitesh')
        ->assertDontSee('New registrations')
        ->assertDontSee('Recent Members')
        ->assertDontSee('Admin Users');

    $data = $response->original->getData();

    expect(collect($data['monthlyTrend']['datasets'])->pluck('permission')->all())->toBe(['admin.contact.index'])
        ->and($data['contactsUnread'])->toBe(0);
});

it('shows the Trust Admin everything', function () {
    signInWithRole('admin');

    $this->get(route('admin.dashboard.index'))->assertOk()
        ->assertSee('Donations verified today')
        ->assertSee('Donations awaiting verification')
        ->assertSee('Secret Sevak')
        ->assertSee('Hidden Hitesh')
        ->assertSee('New registrations awaiting approval')
        ->assertSee('Recent Members');
});

it('shows no verification queue to someone who may look at donations but not verify them', function () {
    actingAsAdmin(['admin.dashboard.index', 'admin.donation.index']);

    $this->get(route('admin.dashboard.index'))->assertOk()
        ->assertDontSee('Donations awaiting verification')
        ->assertDontSee('Latest Submissions')
        ->assertSee('Donations verified today');
});
