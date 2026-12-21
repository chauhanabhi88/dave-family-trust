<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Customer\Models\Customer;
use Modules\Member\Database\Seeders\BackfillMemberProfilesSeeder;
use Modules\Member\Jobs\SendPasswordSetupLinks;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

function importFile(): UploadedFile
{
    $csv = implode("\n", [
        'first_name,last_name,email,mobile,gender,date_of_birth,city,state,country',
        'Ramesh,Patel,ramesh@example.org,9876543210,Male,15-08-1975,Rajkot,Gujarat,India',
        'Sita,Patel,,,Female,,Surat,GJ,IN',
        'Taken,Email,taken@example.org,9876543210,,,,,',
        ',NoFirstName,bad@example.org,12,,,,,',
    ]);

    return UploadedFile::fake()->createWithContent('members.csv', $csv);
}

it('previews without saving, then imports the good rows', function () {
    Customer::factory()->create(['email' => 'taken@example.org']);
    actingAsAdmin();

    $response = $this->post(route('admin.member.import.preview'), ['file' => importFile()])->assertOk();

    expect(collect($response->viewData('rows'))->pluck('status')->all())->toBe(['create', 'create', 'skip', 'fail'])
        ->and(Customer::count())->toBe(1);

    $this->post(route('admin.member.import.run'), ['token' => $response->viewData('token')])
        ->assertRedirect(route('admin.member.index'))
        ->assertSessionHas('success', trans('member::import.done', ['created' => 2, 'skipped' => 1, 'failed' => 1]));

    $ramesh = Customer::where('email', 'ramesh@example.org')->firstOrFail();
    expect($ramesh->memberProfile->approved_at)->not->toBeNull()
        ->and($ramesh->memberProfile->imported_at)->not->toBeNull()
        ->and($ramesh->memberProfile->state_code)->toBe('GJ')
        ->and($ramesh->memberProfile->date_of_birth->format('Y-m-d'))->toBe('1975-08-15')
        ->and(Customer::where('first_name', 'Sita')->value('email'))->toEndWith('.invalid')
        ->and(Storage::disk('local')->allFiles('member/imports'))->toBe([]);
});

it('queues password links only for imported members who have an email', function () {
    Queue::fake();
    Customer::factory()->create(['email' => 'taken@example.org']);
    actingAsAdmin();
    $token = $this->post(route('admin.member.import.preview'), ['file' => importFile()])->viewData('token');

    $this->post(route('admin.member.import.run'), ['token' => $token, 'send_password_links' => 1]);

    Queue::assertPushed(SendPasswordSetupLinks::class, fn (SendPasswordSetupLinks $job) => $job->emails === ['ramesh@example.org']);
});

it('offers a sample file and refuses a made-up import token', function () {
    actingAsAdmin();

    $this->get(route('admin.member.import.sample'))->assertOk()->assertDownload('members-sample.xlsx');
    $this->post(route('admin.member.import.run'), ['token' => '../../.env'])->assertSessionHasErrors('token');
});

it('gives existing accounts a profile, sending unfinished signups to the queue', function () {
    $active = Customer::factory()->create();
    $unfinished = Customer::factory()->newSignup()->create();

    app()->call([new BackfillMemberProfilesSeeder, 'run']);
    app()->call([new BackfillMemberProfilesSeeder, 'run']);

    expect(MemberProfile::count())->toBe(2)
        ->and($active->fresh()->memberProfile->approved_at)->not->toBeNull()
        ->and($unfinished->fresh()->memberProfile->approved_at)->toBeNull()
        ->and(MemberChangeRequest::pending()->count())->toBe(1);
});

it('prunes only the photo folders nothing is waiting on', function () {
    $pending = MemberChangeRequest::factory()->create();
    $done = MemberChangeRequest::factory()->create(['status' => config('member.change_request.status.approved')]);
    $disk = Storage::disk('public');
    $disk->put($pending->pendingFolder().'/a.jpg', 'x');
    $disk->put($done->pendingFolder().'/b.jpg', 'x');
    $disk->put('member/pending/999999/c.jpg', 'x');

    $this->artisan('member:prune-pending-files')->assertSuccessful();

    $disk->assertExists($pending->pendingFolder().'/a.jpg');
    $disk->assertMissing($done->pendingFolder().'/b.jpg');
    // Recent and without a request: it may belong to a save that is still running.
    $disk->assertExists('member/pending/999999/c.jpg');
});
