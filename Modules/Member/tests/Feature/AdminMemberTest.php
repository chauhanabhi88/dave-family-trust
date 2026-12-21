<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Column\Models\Column;
use Modules\Customer\Emails\ResetPasswordMail;
use Modules\Customer\Models\Customer;
use Modules\Member\Database\Seeders\MemberDatabaseSeeder;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;
use Modules\Menu\Models\Menu;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

/**
 * A pending city change from a listed member.
 */
function pendingCityChange(MemberProfile $profile): MemberChangeRequest
{
    return MemberChangeRequest::factory()->create([
        'member_profile_id' => $profile->id,
        'payload' => ['profile' => ['city' => 'Surat']],
    ]);
}

it('adds the sidebar links, columns and permissions, and can be run twice', function () {
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();

    expect(Menu::whereIn('link', ['admin.member.index', 'admin.member_change.index', 'admin.member.import'])->count())->toBe(3)
        ->and(Column::where('menu_id', Menu::where('link', 'admin.member.index')->value('id'))->count())->toBe(11)
        ->and(DB::table('cron')->where('command', 'member:prune-pending-files')->count())->toBe(1)
        ->and(DB::table('cron')->where('command', 'like', 'queue:work%')->count())->toBe(1);
});

it('renders the member list, the queue and every member screen', function () {
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();
    $profile = listedMember(['city' => 'Rajkot'], ['first_name' => 'Nita']);
    MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'name' => 'Ravi Patel']);
    $change = pendingCityChange($profile);
    actingAsAdmin();

    $this->get(route('admin.member.index'))->assertOk()->assertSee('Nita')->assertSee('Rajkot');
    $this->get(route('admin.member.view', $profile->id))->assertOk()->assertSee('Ravi Patel');
    $this->get(route('admin.member.create'))->assertOk()->assertSee('name="member[first_name]"', false);
    $this->get(route('admin.member.edit', $profile->id))->assertOk()->assertSee('Ravi Patel')->assertSee('name="supersede"', false);
    $this->get(route('admin.member.import'))->assertOk();
    $this->get(route('admin.member_change.index'))->assertOk()->assertSee('Nita');
    $this->get(route('admin.member_change.review', $change->id))->assertOk()->assertSee('Surat')->assertSee('Rajkot');
});

it('filters the grid over AJAX', function () {
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();
    listedMember(['city' => 'Rajkot'], ['first_name' => 'Nita']);
    listedMember(['city' => 'Surat'], ['first_name' => 'Bhavesh']);
    actingAsAdmin();

    $html = $this->postJson(route('admin.member.filters'), ['city' => 'Surat'])->assertOk()->json('content.html');

    expect($html)->toContain('Bhavesh')->not->toContain('Nita');
});

it('adds an approved member who can log in', function () {
    actingAsAdmin();

    $this->post(route('admin.member.store'), [
        'member' => adminMemberPayload(['password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd', 'photo' => photoUpload()]),
        'family' => [['name' => 'Sita Shah', 'relationship' => 'wife', 'date_of_birth' => '02-03-1982'], ['name' => '', 'relationship' => '']],
    ])->assertRedirect(route('admin.member.index'))->assertSessionHas('success');

    $customer = Customer::where('email', 'kiran.shah@example.org')->firstOrFail();
    $profile = $customer->memberProfile;

    expect($profile->approved_at)->not->toBeNull()
        ->and($profile->date_of_birth->format('Y-m-d'))->toBe('1980-01-20')
        ->and((int) $customer->status)->toBe(config('core.enabled'))
        ->and(Hash::check('Str0ng!Passw0rd', $customer->password))->toBeTrue()
        ->and($profile->family()->pluck('name')->all())->toBe(['Sita Shah'])
        ->and(MemberChangeRequest::count())->toBe(0);
    Storage::disk('public')->assertExists($profile->photo);
});

it('mails a set-password link when the admin ticks it', function () {
    Notification::fake();
    actingAsAdmin();

    $this->post(route('admin.member.store'), ['member' => adminMemberPayload(), 'send_password_link' => 1])->assertSessionHas('success');

    Notification::assertSentTo(Customer::where('email', 'kiran.shah@example.org')->firstOrFail(), ResetPasswordMail::class);
});

it('summarises each request in the queue and in the activity log', function () {
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();
    $profile = listedMember();
    $change = MemberChangeRequest::factory()->create([
        'member_profile_id' => $profile->id,
        'payload' => ['profile' => ['city' => 'Surat'], 'family' => [
            ['key' => 'na', 'id' => null, '_action' => 'create', 'name' => 'Meera', 'relationship' => 'daughter'],
            ['key' => 'nb', 'id' => null, '_action' => 'create', 'name' => 'Ravi', 'relationship' => 'son'],
        ]],
        'changed_fields' => ['city', 'family'],
    ]);
    actingAsAdmin();

    $this->get(route('admin.member_change.index'))->assertSee(trans('member::member.labels.family').' +2');
    $this->post(route('admin.member_change.approve', $change->id))->assertSessionHas('success');

    expect(DB::table('activity_log')->where('module', 'member')->value('message'))
        ->toContain('update request #'.$change->id)->toContain('city, family');
});

it('publishes an admin edit at once and keeps or drops the pending request as asked', function () {
    $profile = listedMember(['city' => 'Rajkot']);
    $change = pendingCityChange($profile);
    actingAsAdmin();
    $payload = adminMemberPayload(['city' => 'Junagadh']);

    $this->put(route('admin.member.update', $profile->id), ['member' => $payload])->assertSessionHas('success');
    expect($profile->fresh()->city)->toBe('Junagadh')
        ->and($change->fresh()->isPending())->toBeTrue();

    $this->put(route('admin.member.update', $profile->id), ['member' => $payload, 'supersede' => 1]);
    expect($change->fresh()->status)->toBe(config('member.change_request.status.superseded'));
});

it('deactivates, reactivates and deletes a member', function () {
    (new MemberDatabaseSeeder)->setContainer(app())->__invoke();
    $profile = listedMember();
    actingAsAdmin();

    $this->postJson(route('admin.member.update_status'), ['id' => $profile->id, 'status' => config('core.disabled')])->assertOk();
    expect((int) $profile->customer->fresh()->status)->toBe(config('core.disabled'))
        ->and((new Customer)->findForPassport($profile->customer->email))->toBeNull();
    $this->get(route('member.profile', $profile->slug))->assertNotFound();

    $this->postJson(route('admin.member.update_status'), ['id' => $profile->id, 'status' => config('core.enabled')])->assertOk();
    expect((int) $profile->customer->fresh()->status)->toBe(config('core.enabled'));

    $this->delete(route('admin.member.delete', $profile->id))->assertSessionHas('success');
    expect(Customer::withTrashed()->find($profile->customer_id)->trashed())->toBeTrue();
    $this->get(route('member.profile', $profile->slug))->assertNotFound();
});

it('will not activate a registration from the list', function () {
    $profile = MemberProfile::factory()->pendingRegistration()->create();
    actingAsAdmin();

    $this->postJson(route('admin.member.update_status'), ['id' => $profile->id, 'status' => config('core.enabled')])->assertStatus(422);

    expect((int) $profile->customer->fresh()->status)->toBe(config('core.disabled'));
});

it('deletes several members at once', function () {
    $first = listedMember();
    $second = listedMember();
    $kept = listedMember();
    actingAsAdmin();

    $this->delete(route('admin.member.mass_delete'), ['idsToDelete' => $first->id.','.$second->id]);

    expect(Customer::pluck('id')->all())->toBe([$kept->customer_id]);
});

it('exports the filtered members to Excel', function () {
    Excel::fake();
    listedMember(['city' => 'Surat'], ['first_name' => 'Bhavesh']);
    listedMember(['city' => 'Rajkot'], ['first_name' => 'Nita']);
    actingAsAdmin();

    $this->get(route('admin.member.export', ['city' => 'Surat']))->assertOk();

    Excel::assertDownloaded('members-'.now()->format('Y-m-d').'.xlsx', function (MembersExport $export) {
        [$members, $family] = $export->sheets();
        $cells = json_encode([$members->array(), $family->array()]);

        return str_contains($cells, 'Bhavesh') && ! str_contains($cells, 'Nita');
    });
});

it('keeps each screen behind its own permission', function (string $method, string $route, bool $needsId) {
    $profile = listedMember();
    $change = pendingCityChange($profile);
    actingAsAdmin(['admin.dashboard.index']);
    $id = str_contains($route, 'member_change') ? $change->id : $profile->id;

    $this->call($method, route($route, $needsId ? $id : []))->assertForbidden();

    expect($change->fresh()->isPending())->toBeTrue()
        ->and(Customer::count())->toBe(1);
})->with([
    ['GET', 'admin.member.index', false],
    ['GET', 'admin.member.view', true],
    ['GET', 'admin.member.create', false],
    ['GET', 'admin.member.export', false],
    ['GET', 'admin.member.import', false],
    ['DELETE', 'admin.member.delete', true],
    ['GET', 'admin.member_change.review', true],
    ['POST', 'admin.member_change.approve', true],
    ['POST', 'admin.member_change.reject', true],
]);

it('does not decide the same request twice', function () {
    $profile = listedMember(['city' => 'Rajkot']);
    $change = pendingCityChange($profile);
    actingAsAdmin();

    $this->post(route('admin.member_change.approve', $change->id))->assertSessionHas('success');
    $this->post(route('admin.member_change.reject', $change->id), ['note' => 'Too late'])
        ->assertSessionHas('error', trans('member::member_change.messages.not_pending'));

    expect($profile->fresh()->city)->toBe('Surat')
        ->and($change->fresh()->status)->toBe(config('member.change_request.status.approved'));
});
