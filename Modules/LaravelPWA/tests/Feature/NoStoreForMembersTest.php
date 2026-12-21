<?php

beforeEach(function () {
    $this->withoutVite();
});

it('marks every page of a signed-in member as not to be stored', function () {
    actingAsMember();

    expect($this->get('/')->assertOk()->headers->get('Cache-Control'))->toContain('no-store');
});

it('leaves a guest page cacheable', function () {
    expect($this->get('/')->assertOk()->headers->get('Cache-Control'))->not->toContain('no-store');
});
