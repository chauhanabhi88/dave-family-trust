<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Management\Database\Seeders\ManagementColumnSeeder;
use Modules\Management\Database\Seeders\ManagementMenuSeeder;
use Modules\Management\Models\Committee;
use Modules\Management\Models\CommitteeMember;

beforeEach(function () {
    $this->seed(ManagementMenuSeeder::class);
    $this->seed(ManagementColumnSeeder::class);
    Storage::fake('public');
    actingAsAdmin();
});

it('creates a member with a photo and deletes the files with the member', function () {
    $committee = Committee::factory()->create();

    $this->post(route('admin.committee_member.store'), ['committee_member' => [
        'committee_id' => $committee->id, 'name' => 'Asha', 'role' => 'Convener', 'status' => 1,
        'photo' => UploadedFile::fake()->image('a.jpg', 500, 500),
    ]])->assertRedirect();

    $member = CommitteeMember::firstOrFail();
    expect($member->role)->toBe('Convener')->and($member->photo)->toStartWith('management/committee-members/');
    Storage::disk('public')->assertExists([$member->photo, $member->photo_thumb]);

    $this->delete(route('admin.committee_member.delete', $member->id))->assertRedirect();

    expect(CommitteeMember::count())->toBe(0);
    Storage::disk('public')->assertMissing([$member->photo, $member->photo_thumb]);
});

it('renders the create and edit forms', function () {
    $member = CommitteeMember::factory()->create();

    $this->get(route('admin.committee_member.create'))->assertOk()->assertSee($member->committee->name);
    $this->get(route('admin.committee_member.edit', $member->id))->assertOk()->assertSee($member->name);
});

it('needs a committee that exists and is not deleted', function () {
    $deleted = Committee::factory()->create();
    $deleted->delete();

    foreach ([null, 999999, $deleted->id] as $committeeId) {
        $this->post(route('admin.committee_member.store'), ['committee_member' => [
            'committee_id' => $committeeId, 'name' => 'x', 'role' => 'Member', 'status' => 1,
        ]])->assertSessionHasErrors('committee_member.committee_id');
    }
});

it('opens the list filtered to one committee from the members link', function () {
    $youth = Committee::factory()->create();
    CommitteeMember::factory()->for($youth)->create(['name' => 'Youth Person']);
    CommitteeMember::factory()->create(['name' => 'Other Person']);

    $this->get(route('admin.committee.members', $youth->id))->assertRedirect(route('admin.committee_member.index'));

    $this->get(route('admin.committee_member.index'))->assertOk()->assertSee('Youth Person')->assertDontSee('Other Person');
});

it('hides members of a deleted committee', function () {
    $gone = Committee::factory()->create();
    CommitteeMember::factory()->for($gone)->create(['name' => 'Hidden Person']);
    $gone->delete();

    $this->get(route('admin.committee_member.index'))->assertOk()->assertDontSee('Hidden Person');
    expect(CommitteeMember::count())->toBe(1);
});

it('keeps select all inside the committee being shown', function () {
    $youth = Committee::factory()->create();
    CommitteeMember::factory()->count(2)->for($youth)->create();
    $other = CommitteeMember::factory()->create();

    $this->get(route('admin.committee.members', $youth->id));
    $this->delete(route('admin.committee_member.mass_delete'), ['selectAll' => 1])->assertRedirect();

    expect(CommitteeMember::pluck('id')->all())->toBe([$other->id]);
});

it('deletes only the ticked members', function () {
    [$a, $b] = CommitteeMember::factory()->count(2)->create()->all();

    $this->delete(route('admin.committee_member.mass_delete'), ['idsToDelete' => (string) $a->id]);

    expect(CommitteeMember::pluck('id')->all())->toBe([$b->id]);
});

it('asks for a committee before sorting and saves the order within it', function () {
    $youth = Committee::factory()->create();
    [$a, $b] = CommitteeMember::factory()->count(2)->for($youth)->create()->all();
    $stranger = CommitteeMember::factory()->create(['name' => 'Stranger']);

    $this->get(route('admin.committee_member.sort'))->assertOk()->assertDontSee($a->name);
    $this->get(route('admin.committee_member.sort', ['committee_id' => $youth->id]))->assertOk()->assertSee($a->name)->assertDontSee('Stranger');

    $this->postJson(route('admin.committee_member.sort.save'), ['committee_id' => $youth->id, 'order' => [$b->id, $a->id]])->assertJson(['type' => 'success']);
    expect($b->fresh()->sort_order)->toBe(1)->and($a->fresh()->sort_order)->toBe(2);

    $this->postJson(route('admin.committee_member.sort.save'), ['committee_id' => $youth->id, 'order' => [$stranger->id, $a->id]])->assertStatus(422);
    $this->postJson(route('admin.committee_member.sort.save'), ['order' => [$a->id]])->assertStatus(422);
    expect($a->fresh()->sort_order)->toBe(2);
});
