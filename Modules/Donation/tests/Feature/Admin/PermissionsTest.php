<?php

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('refuses an admin without the permission', function (string $method, string $route) {
    $donation = storedDonation(state: 'verified');
    $story = publishedStory();
    actingAsAdmin(['admin.dashboard.index']);

    $id = str_contains($route, 'donor_story') ? $story->id : $donation->id;

    $this->{$method}(route($route, str_contains($route, '.index') || str_ends_with($route, '.store') ? [] : $id))->assertForbidden();
})->with([
    ['get', 'admin.donation.index'],
    ['get', 'admin.donation.view'],
    ['get', 'admin.donation.donor_photo'],
    ['post', 'admin.donation.correct'],
    ['post', 'admin.donation.verify'],
    ['post', 'admin.donation.reject'],
    ['post', 'admin.donation.create_story'],
    ['get', 'admin.donation.receipt'],
    ['post', 'admin.donation.resend_receipt'],
    ['post', 'admin.donation.refund'],
    ['get', 'admin.donation.export'],
    ['get', 'admin.donation.integrity'],
    ['get', 'admin.donor_story.index'],
    ['post', 'admin.donor_story.store'],
    ['delete', 'admin.donor_story.delete'],
]);
