<?php

use Illuminate\Support\Facades\DB;

it('renames the stored Customer Name column label to Member Name and is repeatable', function () {
    $menuId = DB::table('menu')->insertGetId(['label' => 'Member List', 'link' => 'admin.customer.index']);
    DB::table('columns')->insert([
        'name' => 'Customer Name', 'code' => 'first_name', 'description' => 'Customer Name ',
        'sort_order' => 4, 'is_default' => 2, 'menu_id' => $menuId, 'is_sortable' => 1,
    ]);
    $migration = require base_path('Modules/Column/database/migrations/2026_12_20_000001_relabel_customer_column_as_member.php');

    $migration->up();
    $migration->up();

    $row = DB::table('columns')->where('code', 'first_name')->first();
    expect($row->name)->toBe('Member Name')->and($row->description)->toBe('Member Name');
});

it('leaves no admin-visible "Customer" wording in the module language files', function () {
    $offenders = [];
    foreach (glob(base_path('Modules/*/resources/lang/en/*.php')) as $file) {
        $lines = require $file;
        array_walk_recursive($lines, function ($value, $key) use ($file, &$offenders) {
            if (is_string($value) && preg_match('/\bcustomers?\b/i', $value)) {
                $offenders[] = basename($file).":$key => $value";
            }
        });
    }

    expect($offenders)->toBe([]);
});
