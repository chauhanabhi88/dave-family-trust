<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;

beforeEach(function () {
    Storage::fake('public');

    $this->repository = new class(new class extends Model
    {
        protected $guarded = [];
    }) extends EloquentBaseRepository {};
});

it('scales a large image down to the maximum width', function () {
    $file = UploadedFile::fake()->image('a.jpg', 4000, 3000);

    $stored = $this->repository->storeImage($file, 'trustee', ['max_width' => 1920, 'max_height' => 1920], 'public');

    Storage::disk('public')->assertExists($stored['path']);
    $size = getimagesizefromstring(Storage::disk('public')->get($stored['path']));

    expect($stored['width'])->toBe(1920)
        ->and($stored['height'])->toBe(1440)
        ->and([$size[0], $size[1]])->toBe([1920, 1440])
        ->and($stored['thumb'])->toBeNull();
});

it('creates a square cover thumbnail', function () {
    $file = UploadedFile::fake()->image('a.jpg', 4000, 3000);

    $stored = $this->repository->storeImage($file, 'gallery', [
        'max_width' => 1920,
        'thumb' => ['w' => 600, 'h' => 600, 'fit' => 'cover'],
    ], 'public');

    Storage::disk('public')->assertExists($stored['thumb']);
    $size = getimagesizefromstring(Storage::disk('public')->get($stored['thumb']));

    expect([$size[0], $size[1]])->toBe([600, 600])
        ->and($stored['thumb'])->toContain('thumbnails/');
});

it('crops to an exact size with fit cover', function () {
    $file = UploadedFile::fake()->image('a.png', 2000, 1000);

    $stored = $this->repository->storeImage($file, 'student', ['max_width' => 1000, 'max_height' => 1200, 'fit' => 'cover'], 'public');

    expect([$stored['width'], $stored['height']])->toBe([1000, 1200]);
});

it('converts to webp when asked', function () {
    $file = UploadedFile::fake()->image('a.jpg', 800, 600);

    $stored = $this->repository->storeImage($file, 'member', ['format' => 'webp'], 'public');

    expect($stored['path'])->toEndWith('.webp')
        ->and(getimagesizefromstring(Storage::disk('public')->get($stored['path']))['mime'])->toBe('image/webp');
});

it('keeps the original size when no options are given and never enlarges', function () {
    $file = UploadedFile::fake()->image('a.jpg', 300, 200);

    $stored = $this->repository->storeImage($file, 'misc', [], 'public');

    expect([$stored['width'], $stored['height']])->toBe([300, 200]);
});

it('stores a pdf under a slugged, timestamped name', function () {
    $file = UploadedFile::fake()->create('News Bulletin Dec 2026.pdf', 240, 'application/pdf');

    $stored = $this->repository->uploadPdf($file, 'website/bulletins');

    Storage::disk('public')->assertExists($stored['path']);
    expect($stored['path'])->toMatch('~^website/bulletins/news-bulletin-dec-2026-\d{14}\.pdf$~')
        ->and($stored['original'])->toBe('News Bulletin Dec 2026.pdf')
        ->and($stored['size'])->toBe(240 * 1024);
});

it('leaves the legacy uploadImage() behaviour unchanged', function () {
    $model = new class extends Model
    {
        protected $guarded = [];
    };
    $repository = new class($model) extends EloquentBaseRepository {};
    $file = UploadedFile::fake()->image('photo.jpg', 800, 600);
    $request = Request::create('/x', 'POST', [], [], ['photo' => $file]);

    $data = $repository->setUploadParams([
        'module_name' => 'coretest',
        'dbfield' => 'photo',
        'thumbnail' => true,
        'thumbnail_size' => 100,
    ])->uploadImage($request);

    expect($data)->toHaveKey('photo')
        ->and($data['photo'])->toBe($file->hashName());
    Storage::disk('public')->assertExists('coretest/'.$file->hashName());
    Storage::disk('public')->assertExists('coretest/thumbnails/'.$file->hashName());
});
