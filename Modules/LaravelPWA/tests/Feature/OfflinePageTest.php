<?php

use Illuminate\Support\Facades\DB;

it('shows the offline message and links without a session or member data', function () {
    setModuleSettings('laravelpwa', ['offline_message' => 'No internet right now.']);
    actingAsMember();

    $response = $this->get('/offline')->assertOk()
        ->assertSee('You are offline')
        ->assertSee('No internet right now.')
        ->assertSee('Try again')
        ->assertSee('href="/gallery"', false)
        ->assertSee('href="/donation"', false)
        ->assertDontSee('csrf', false)
        ->assertDontSee('@vite', false);

    expect($response->headers->getCookies())->toBeEmpty()
        ->and($response->headers->get('Cache-Control'))->not->toContain('no-store');
});

it('still renders when the database is down', function () {
    config(['database.connections.broken' => array_merge(config('database.connections.mysql'), ['host' => '127.0.0.1', 'port' => 1])]);
    $working = DB::getDefaultConnection();
    DB::setDefaultConnection('broken');

    try {
        $this->get('/offline')->assertOk()->assertSee('You are offline');
    } finally {
        DB::setDefaultConnection($working);
    }
});
