<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The Summernote temp-image upload must be reachable only by an authenticated admin and must
 * accept only raster images (Findings 1 and 3 of the 2026-12-30 security assessment).
 */
beforeEach(function () {
    Storage::fake('public');
});

it('rejects an unauthenticated upload', function () {
    $response = $this->post(route('admin.summernote.image_upload_temp'), [
        'image' => UploadedFile::fake()->image('ok.png', 20, 20),
    ]);

    $response->assertRedirect();
    expect($response->isSuccessful())->toBeFalse();
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('rejects a non-image file from an authenticated admin', function () {
    actingAsAdmin();

    $response = $this->postJson(route('admin.summernote.image_upload_temp'), [
        'image' => UploadedFile::fake()->create('shell.php', 8, 'application/x-php'),
    ]);

    $response->assertStatus(422)->assertJson(['type' => 'error']);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('stores a valid image for an authenticated admin', function () {
    actingAsAdmin();

    $response = $this->postJson(route('admin.summernote.image_upload_temp'), [
        'image' => UploadedFile::fake()->image('photo.png', 20, 20),
    ]);

    $response->assertOk();
    expect($response->json('imagePath'))->toContain('/storage/summernote_temp/')
        ->and($response->json('imagePath'))->toEndWith('.png');
    expect(Storage::disk('public')->allFiles('summernote_temp'))->toHaveCount(1);
});
