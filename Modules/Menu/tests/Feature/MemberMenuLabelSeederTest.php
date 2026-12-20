<?php

use Illuminate\Support\Facades\DB;
use Modules\Menu\Database\Seeders\MemberMenuLabelSeeder;
use Modules\Menu\Models\Menu;

/**
 * Builds the legacy sidebar group the way an old database has it, with ids that differ
 * from the fresh-install seeder.
 *
 * @return array{parent: Menu, children: array<string, Menu>}
 */
function legacyCustomerGroup(): array
{
    Menu::insert([['label' => 'Padding row', 'parent_id' => 0, 'link' => null, 'sort_order' => 9, 'status' => 1, 'is_system' => 2]]);
    $parent = Menu::create(['label' => 'Customers', 'parent_id' => 0, 'link' => null, 'sort_order' => 1, 'status' => 1, 'is_system' => 2]);

    $children = [];
    foreach ([
        'admin.customer.index' => 'Customer List',
        'admin.customer.create' => 'Add Customer',
        'admin.customer.deletedCustomer' => 'Deleted Customers',
        'admin.customer.group.index' => 'Customer Group List',
        'admin.customer.group.create' => 'Add Customer Group',
        'admin.customerloginlog.index' => 'Customer Login Log',
        'admin.customerLog.index' => 'Customer Online Log List',
    ] as $link => $label) {
        $children[$link] = Menu::create(['label' => $label, 'parent_id' => $parent->id, 'link' => $link, 'sort_order' => count($children), 'status' => 2, 'is_system' => 2]);
    }

    return compact('parent', 'children');
}

it('relabels the old Customer rows as Member rows and leaves links, order and status alone', function () {
    ['parent' => $parent, 'children' => $children] = legacyCustomerGroup();

    (new MemberMenuLabelSeeder)->run();

    foreach (MemberMenuLabelSeeder::LABELS as $link => $label) {
        $row = Menu::where('link', $link)->first();
        expect($row->label)->toBe($label)
            ->and($row->id)->toBe($children[$link]->id)
            ->and($row->parent_id)->toBe($parent->id)
            ->and((int) $row->status)->toBe(2)
            ->and((int) $row->sort_order)->toBe((int) $children[$link]->sort_order);
    }
    expect($parent->fresh()->label)->toBe('Member Accounts');
});

it('changes nothing when run a second time', function () {
    legacyCustomerGroup();
    (new MemberMenuLabelSeeder)->run();
    $before = DB::table('menu')->orderBy('id')->get()->toArray();

    (new MemberMenuLabelSeeder)->run();

    expect(DB::table('menu')->orderBy('id')->get()->toArray())->toEqual($before);
});

it('does nothing on a database without the Customer rows', function () {
    Menu::create(['label' => 'Dashboard', 'parent_id' => 0, 'link' => 'admin.dashboard.index', 'sort_order' => 0, 'status' => 1, 'is_system' => 1]);
    $before = DB::table('menu')->get()->toArray();

    (new MemberMenuLabelSeeder)->run();

    expect(DB::table('menu')->get()->toArray())->toEqual($before);
});

it('leaves an unrelated group called Members alone', function () {
    legacyCustomerGroup();
    $memberModuleGroup = Menu::create(['label' => 'Members', 'parent_id' => 0, 'link' => null, 'sort_order' => 3, 'status' => 1, 'is_system' => 2]);

    (new MemberMenuLabelSeeder)->run();

    expect($memberModuleGroup->fresh()->label)->toBe('Members');
});

it('is reachable through module:seed with the class option', function () {
    ['parent' => $parent] = legacyCustomerGroup();

    $this->artisan('module:seed', ['module' => 'Menu', '--class' => 'MemberMenuLabelSeeder'])->assertSuccessful();

    expect($parent->fresh()->label)->toBe('Member Accounts')
        ->and(Menu::where('link', 'admin.customer.index')->value('label'))->toBe('Member List');
});
