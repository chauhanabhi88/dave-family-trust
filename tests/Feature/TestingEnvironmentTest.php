<?php

/*
 * Guards the test harness itself. If any of these fail, feature tests could be
 * reading the dev config cache and therefore writing to the real database.
 */

it('runs against the dedicated testing database, never the dev database', function () {
    expect(config('database.default'))->toBe('mysql')
        ->and(config('database.connections.mysql.database'))->toBe('trust_testing');
});

it('ignores the dev config and route caches', function () {
    expect(app()->configurationIsCached())->toBeFalse()
        ->and(app()->routesAreCached())->toBeFalse();
});

it('registers admin routes under the backend prefix without a config cache', function () {
    expect(route('backend_login', [], false))->toBe('/backend/login')
        ->and(route('admin.user.index', [], false))->toBe('/backend/user')
        ->and(route('admin.role.index', [], false))->toBe('/backend/role')
        ->and(route('admin.menu.index', [], false))->toBe('/backend/menu')
        ->and(route('admin.column.index', [], false))->toBe('/backend/column')
        ->and(route('admin.module.index', [], false))->toBe('/backend/module');
});
