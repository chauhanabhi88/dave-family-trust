<?php

it('reports a failed module seed with a failing exit code', function () {
    $this->artisan('module:seed', ['module' => ['Mail'], '--class' => 'NoSuchSeeder', '--force' => true])
        ->assertFailed();
});
