<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\LaravelPWA\Services\PwaIconService;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * Width, height and the colour of the top-left pixel.
 *
 * @return array{0: int, 1: int, 2: string}
 */
function iconDetails(TestResponse $response): array
{
    $image = imagecreatefrompng($response->baseResponse->getFile()->getPathname());
    $pixel = imagecolorsforindex($image, imagecolorat($image, 0, 0));

    return [imagesx($image), imagesy($image), sprintf('#%02X%02X%02X', $pixel['red'], $pixel['green'], $pixel['blue'])];
}

function storedSquare(string $path, int $size, array $rgb = [255, 0, 0]): void
{
    $image = imagecreatetruecolor($size, $size);
    imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
    ob_start();
    imagepng($image);
    Storage::disk('public')->put($path, ob_get_clean());
}

it('serves every size, from the bundled icon when nothing is uploaded', function (string $size, int $pixels) {
    $response = $this->get('/pwa/icon-'.$size.'.png')->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=604800')
        ->and(array_slice(iconDetails($response), 0, 2))->toBe([$pixels, $pixels]);
})->with([['192', 192], ['512', 512], ['maskable-512', 512], ['180', 180]]);

it('uses the uploaded app icon, with a background-coloured border on the maskable one', function () {
    storedSquare('settings/laravelpwa/app_icon-1.png', 600);
    setModuleSettings('laravelpwa', ['app_icon' => 'settings/laravelpwa/app_icon-1.png', 'background_color' => '#00FF00']);

    expect(iconDetails($this->get('/pwa/icon-192.png'))[2])->toBe('#FF0000')
        ->and(iconDetails($this->get('/pwa/icon-maskable-512.png'))[2])->toBe('#00FF00');
});

it('falls back to a large enough website favicon', function () {
    storedSquare('settings/website/favicon-1.png', 256, [0, 0, 255]);
    setModuleSettings('website', ['favicon' => 'settings/website/favicon-1.png']);

    expect(iconDetails($this->get('/pwa/icon-512.png'))[2])->toBe('#0000FF');
});

it('does not stretch a tiny favicon into an app icon', function () {
    storedSquare('settings/website/favicon-2.png', 32, [0, 0, 255]);
    setModuleSettings('website', ['favicon' => 'settings/website/favicon-2.png']);

    expect(iconDetails($this->get('/pwa/icon-192.png'))[2])->not->toBe('#0000FF');
});

it('gives a new icon a new address and removes the old files', function () {
    $icons = new PwaIconService;
    $before = $icons->url('192');
    $this->get($before)->assertOk();

    storedSquare('settings/laravelpwa/app_icon-2.png', 512);
    setModuleSettings('laravelpwa', ['app_icon' => 'settings/laravelpwa/app_icon-2.png']);

    expect($icons->url('192'))->not->toBe($before);
    $this->get($icons->url('192'))->assertOk();
    expect(Storage::disk('public')->directories(PwaIconService::FOLDER))->toHaveCount(1);
});

it('knows no other sizes', function () {
    $this->get('/pwa/icon-4096.png')->assertNotFound();
});

it('refuses an app icon that is small or not square and keeps the old one', function (int $width, int $height) {
    actingAsAdmin();
    setModuleSettings('laravelpwa', ['app_icon' => 'settings/laravelpwa/old.png']);

    $this->post(route('admin.settings.save', updateUrlParams()), [
        'last_module' => 'laravelpwa',
        'db' => ['laravelpwa' => ['pwa_enabled' => config('core.no')]],
        'db_file' => ['laravelpwa' => ['app_icon' => UploadedFile::fake()->image('icon.png', $width, $height)]],
    ])->assertSessionHas('error', 'The app icon must be a square PNG of at least 512×512 pixels.');

    expect(settings('laravelpwa', 'app_icon'))->toBe('settings/laravelpwa/old.png');
})->with([[256, 256], [800, 512]]);

it('saves a square app icon from the settings screen', function () {
    actingAsAdmin();

    $this->post(route('admin.settings.save', updateUrlParams()), [
        'last_module' => 'laravelpwa',
        'db' => ['laravelpwa' => ['pwa_enabled' => config('core.yes')]],
        'db_file' => ['laravelpwa' => ['app_icon' => UploadedFile::fake()->image('icon.png', 512, 512)]],
    ])->assertSessionHas('success');

    Storage::disk('public')->assertExists(settings('laravelpwa', 'app_icon'));
});
