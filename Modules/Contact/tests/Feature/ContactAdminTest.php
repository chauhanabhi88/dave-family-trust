<?php

use Modules\Column\Models\Column;
use Modules\Contact\Database\Seeders\ContactMenuSeeder;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Menu\Models\Menu;

beforeEach(function () {
    $this->seed(ContactMenuSeeder::class);
    foreach (['admin.contact.index', 'admin.suggestion.index'] as $link) {
        $menuId = Menu::where('link', $link)->value('id');
        foreach (['id', 'name', 'email', 'is_read'] as $position => $code) {
            Column::create(['code' => $code, 'menu_id' => $menuId, 'name' => $code, 'description' => $code, 'sort_order' => $position, 'is_default' => 1, 'is_sortable' => 1]);
        }
    }
    actingAsAdmin();
});

it('has the new columns with safe defaults for existing rows', function () {
    $row = Contact::create(['name' => 'Old', 'email' => 'old@example.org', 'content' => 'x'])->fresh();

    expect($row->type)->toBe(1)->and($row->is_read)->toBe(2)->and($row->read_at)->toBeNull();
});

it('lists only contact messages on the contact grid and only suggestions on the suggestion grid', function () {
    Contact::factory()->create(['name' => 'Contact Person']);
    Contact::factory()->suggestion()->create(['name' => 'Suggestion Person']);

    $this->get(route('admin.contact.index'))->assertOk()->assertSee('Contact Person')->assertDontSee('Suggestion Person');
    $this->get(route('admin.suggestion.index'))->assertOk()->assertSee('Suggestion Person')->assertDontSee('Contact Person');
});

it('marks unread rows with a badge and bold row', function () {
    Contact::factory()->create(['name' => 'Fresh One']);
    Contact::factory()->read()->create(['name' => 'Seen One']);

    $html = $this->get(route('admin.contact.index'))->getContent();

    expect(substr_count($html, 'badge-warning'))->toBe(1);
});

it('marks a message read when it is opened', function () {
    $admin = actingAsAdmin();
    $contact = Contact::factory()->create();

    $this->get(route('admin.contact.view', $contact->id))->assertOk();

    $contact->refresh();
    expect($contact->is_read)->toBe(1)->and($contact->read_at)->not->toBeNull()->and($contact->read_by)->toBe($admin->id);
});

it('marks a suggestion read when it is opened and refuses a contact id on the suggestion screen', function () {
    $suggestion = Contact::factory()->suggestion()->create();
    $contact = Contact::factory()->create();

    $this->get(route('admin.suggestion.view', $suggestion->id))->assertOk();
    expect($suggestion->fresh()->is_read)->toBe(1);

    $this->get(route('admin.suggestion.view', $contact->id))->assertRedirect(route('admin.suggestion.index', updateUrlParams()));
    expect($contact->fresh()->is_read)->toBe(2);
});

it('bulk marks messages read and unread within their own type', function () {
    $a = Contact::factory()->create();
    $b = Contact::factory()->create();
    $suggestion = Contact::factory()->suggestion()->create();

    $this->postJson(route('admin.contact.mark_read'), ['ids' => [$a->id, $b->id, $suggestion->id], 'read' => 1])->assertOk()->assertJson(['count' => 2]);
    expect($a->fresh()->is_read)->toBe(1)->and($suggestion->fresh()->is_read)->toBe(2);

    $this->postJson(route('admin.contact.mark_read'), ['ids' => [$a->id], 'read' => 2])->assertOk();
    expect($a->fresh()->is_read)->toBe(2)->and($a->fresh()->read_at)->toBeNull();
});

it('counts unread rows per type', function () {
    Contact::factory()->count(2)->create();
    Contact::factory()->read()->create();
    Contact::factory()->suggestion()->create();

    $repository = app(ContactRepository::class);

    expect($repository->countUnread(1))->toBe(2)->and($repository->countUnread(2))->toBe(1);
});

it('deletes one message and mass deletes without crossing types', function () {
    $contacts = Contact::factory()->count(2)->create();
    $suggestions = Contact::factory()->suggestion()->count(2)->create();

    $this->delete(route('admin.contact.delete', $suggestions[0]->id))->assertRedirect();
    expect(Contact::count())->toBe(4);

    $this->delete(route('admin.contact.mass_delete'), ['selectAll' => 1])->assertRedirect();
    expect(Contact::contacts()->count())->toBe(0)->and(Contact::suggestions()->count())->toBe(2);

    $this->delete(route('admin.suggestion.mass_delete'), ['idsToDelete' => $suggestions[0]->id.','.$contacts[0]->id])->assertRedirect();
    expect(Contact::suggestions()->count())->toBe(1);
});

it('exports only rows of the right type', function () {
    Contact::factory()->count(2)->create();
    Contact::factory()->suggestion()->create();

    $repository = app(ContactRepository::class);

    expect($repository->export(request(), ['type' => 1]))->toHaveCount(2)
        ->and($repository->export(request(), ['type' => 2]))->toHaveCount(1)
        ->and($repository->export(request(), ['type' => 2])[0])->toHaveKeys(['type', 'is_read', 'created_at']);

});

it('denies the suggestion and mark-read routes without their permissions', function (string $method, string $route) {
    actingAsAdmin(['admin.dashboard.index']);

    $this->{$method}(route($route, 1))->assertForbidden();
})->with([
    ['get', 'admin.suggestion.index'],
    ['post', 'admin.suggestion.filters'],
    ['get', 'admin.suggestion.view'],
    ['delete', 'admin.suggestion.delete'],
    ['delete', 'admin.suggestion.mass_delete'],
    ['post', 'admin.suggestion.export'],
    ['post', 'admin.suggestion.mark_read'],
    ['post', 'admin.contact.mark_read'],
]);

it('seeds the Enquiries menu once and keeps the contact menu row id', function () {
    $contactMenuId = Menu::where('link', 'admin.contact.index')->value('id');

    $this->seed(ContactMenuSeeder::class);

    expect(Menu::where('label', 'Enquiries')->count())->toBe(1)
        ->and(Menu::where('link', 'admin.suggestion.index')->count())->toBe(1)
        ->and(Menu::where('link', 'admin.contact.index')->value('id'))->toBe($contactMenuId);
});
