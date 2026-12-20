<?php

use Illuminate\Support\Facades\Auth;

it('logs out on POST and flashes the PWA cache-clear flag', function () {
    actingAsMember();

    $this->post(route('customer.logout'))
        ->assertRedirect()
        ->assertSessionHas('pwa_clear', 1);

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('records the logout in the login log', function () {
    $member = actingAsMember();

    $this->post(route('customer.logout'));

    $this->assertDatabaseHas('customer_login_log', ['customer_id' => $member->id, 'action' => 'logout']);
});

it('only redirects to My Account on GET and keeps the member logged in', function () {
    actingAsMember();

    $this->get('/customer/logout')->assertRedirect(route('customer.myaccount'));

    expect(Auth::guard('customer')->check())->toBeTrue();
});

it('keeps logout as a named POST route', function () {
    expect(route('customer.logout', [], false))->toBe('/customer/logout')
        ->and(app('router')->getRoutes()->getByName('customer.logout')->methods())->toBe(['POST']);
});
