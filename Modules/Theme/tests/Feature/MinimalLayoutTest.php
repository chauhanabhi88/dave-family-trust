<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

it('renders the minimal layout with the database unreachable', function () {
    View::addNamespace('themetest', __DIR__.'/views');
    config(['database.connections.mysql.host' => '203.0.113.1', 'database.connections.mysql.port' => 1]);
    DB::purge('mysql');

    try {
        $html = view('themetest::error')->render();
    } finally {
        config(['database.connections.mysql.host' => env('DB_HOST', '127.0.0.1'), 'database.connections.mysql.port' => env('DB_PORT', 3306)]);
        DB::purge('mysql');
    }

    expect($html)->toContain('Something went wrong')->toContain('<main class="card" id="content">')->not->toContain('/build/');
});
