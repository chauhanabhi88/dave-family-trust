<?php

use Modules\Management\Database\Seeders\ManagementMenuSeeder;
use Modules\Menu\Models\Menu;

dataset('management routes', function () {
    $actions = [
        'index' => 'get', 'filters' => 'post', 'create' => 'get', 'store' => 'post', 'edit' => 'get', 'update' => 'put',
        'update_status' => 'post', 'delete' => 'delete', 'mass_delete' => 'delete', 'sort' => 'get', 'sort.save' => 'post',
    ];

    foreach (['past_chairman', 'trustee', 'committee', 'committee_member'] as $entity) {
        foreach ($actions as $action => $method) {
            yield "$entity.$action" => [$method, "admin.$entity.$action"];
        }
    }

    yield 'committee.members' => ['get', 'admin.committee.members'];
});

it('forbids every route without its permission', function (string $method, string $route) {
    actingAsAdmin(['admin.dashboard.index']);
    $needsId = preg_match('/\.(edit|update|delete|members)$/', $route) === 1;

    $this->{$method}(route($route, $needsId ? [1] : []))->assertForbidden();
})->with('management routes');

it('seeds one Management menu group and grants the admin roles its permissions once', function () {
    $master = actingAsAdmin(['admin.dashboard.index']);
    $master->role->update(['slug' => 'admin']);
    $editor = actingAsAdmin(['admin.page.index']);
    $editor->role->update(['slug' => 'someone_else']);

    $this->seed(ManagementMenuSeeder::class);
    $this->seed(ManagementMenuSeeder::class);

    $granted = json_decode($master->role->fresh()->permissions, true);
    $group = Menu::where('label', 'Management')->where('parent_id', 0)->get();

    expect($group)->toHaveCount(1)
        ->and(Menu::where('parent_id', $group->first()->id)->count())->toBe(4)
        ->and($granted)->toContain('admin.dashboard.index', 'admin.trustee.index', 'admin.committee_member.mass_delete')
        ->and(count($granted))->toBe(count(array_unique($granted)))
        ->and(json_decode($editor->role->fresh()->permissions, true))->toBe(['admin.page.index']);
});
