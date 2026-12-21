<?php

use Illuminate\Support\Facades\Route;

it('has no way to type in, edit or delete a donation, and no payment webhook', function (string $route) {
    expect(Route::has($route))->toBeFalse();
})->with(['admin.donation.create', 'admin.donation.edit', 'admin.donation.delete', 'admin.donation.mass_delete', 'donation.webhook']);
