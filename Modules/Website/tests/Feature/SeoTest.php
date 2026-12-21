<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Pages\Models\Pages;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
    Cache::flush();
});

function headOf(string $url): string
{
    $html = test()->get($url)->assertOk()->getContent();

    return substr($html, 0, (int) strpos($html, '</head>'));
}

function uploadWebsiteImage(string $key, string $name, int $width, int $height): string
{
    $path = UploadedFile::fake()->image($name, $width, $height)->storeAs('settings/website', $name, 'public');
    setModuleSettings('website', [$key => $path]);

    return $path;
}

it('titles the home page "site — tagline" and describes it from the settings', function () {
    setModuleSettings('website', ['site_name' => 'Parivar Trust', 'tagline' => 'One family', 'default_meta_description' => 'The community trust.']);

    expect(headOf('/'))
        ->toContain('<title>Parivar Trust — One family</title>')
        ->toContain('<meta name="description" content="The community trust.">')
        ->toContain('property="og:title" content="Parivar Trust — One family"');
});

it('uses the default share image when a page has none of its own', function () {
    $path = uploadWebsiteImage('default_share_image', 'share.jpg', 1200, 630);

    expect(headOf('/contact-us'))->toContain('property="og:image" content="'.url(Storage::disk('public')->url($path)).'"');
});

it('escapes a title and description once, not twice', function () {
    $page = Pages::factory()->create(['slug' => 'terms-test']);
    DB::table('pages_translation')->where('page_id', $page->id)->update(['title' => 'Terms & Conditions', 'meta_description' => "The Trust's terms"]);

    expect(headOf('/terms-test'))
        ->toContain('<title>Terms &amp; Conditions | ')
        ->toContain('content="The Trust&#039;s terms"')
        ->not->toContain('&amp;amp;')
        ->not->toContain('&amp;#039;');
});

it('describes the contact page with the temple address', function () {
    setModuleSettings('website', ['temple_address' => "Amran village,\nJamnagar district"]);

    expect(headOf('/contact-us'))->toContain('<meta name="description" content="Amran village, Jamnagar district">');
});

it('builds the browser and home-screen icons from the uploaded favicon', function () {
    uploadWebsiteImage('favicon', 'favicon-1.png', 512, 512);

    $head = headOf('/contact-us');
    $disk = Storage::disk('public');
    $folder = 'settings/website/icons/'.substr(sha1('settings/website/favicon-1.png'), 0, 12);

    expect($head)->toContain('rel="icon" href="'.$disk->url($folder.'/favicon.ico').'"')
        ->toContain('rel="icon" type="image/png" sizes="32x32"')
        ->toContain('rel="apple-touch-icon" href="'.$disk->url($folder.'/apple-touch-icon.png').'"')
        ->and(array_slice(getimagesizefromstring($disk->get($folder.'/favicon-32.png')), 0, 2))->toBe([32, 32])
        ->and(array_slice(getimagesizefromstring($disk->get($folder.'/apple-touch-icon.png')), 0, 2))->toBe([180, 180])
        ->and(substr($disk->get($folder.'/favicon.ico'), 0, 6))->toBe(pack('vvv', 0, 1, 1));

    uploadWebsiteImage('favicon', 'favicon-2.png', 256, 256);
    headOf('/contact-us');

    $disk->assertMissing($folder.'/favicon.ico');
    expect($disk->directories('settings/website/icons'))->toHaveCount(1);
});

it('links the default icon when no favicon is uploaded, and an .ico upload as it is', function () {
    expect(headOf('/contact-us'))->toContain('rel="icon" href="'.asset('favicon.ico').'"');

    Storage::disk('public')->put('settings/website/favicon-1.ico', 'ico');
    setModuleSettings('website', ['favicon' => 'settings/website/favicon-1.ico']);

    expect(headOf('/contact-us'))->toContain('rel="icon" href="'.Storage::disk('public')->url('settings/website/favicon-1.ico').'"');
});

it('lists the enabled gallery albums in the sitemap', function () {
    setModuleSettings('website', ['enable_sitemap' => config('core.yes')]);
    GalleryAlbum::factory()->create(['slug' => 'navratri']);
    GalleryAlbum::factory()->create(['slug' => 'hidden-album', 'status' => config('core.disabled')]);

    $this->get('/sitemap.xml')->assertOk()
        ->assertSee(url('/gallery/navratri'), false)
        ->assertDontSee('hidden-album', false);
});
