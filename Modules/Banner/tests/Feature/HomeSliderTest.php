<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Banner\Database\Seeders\HomeSliderGroupSeeder;
use Modules\Banner\Models\Banner;
use Modules\Banner\Models\BannerGroup;
use Modules\Banner\Repositories\BannerGroupRepository;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeBanner(BannerGroup $group, array $attributes = []): Banner
{
    $banner = Banner::create(array_merge([
        'group_id' => $group->id,
        'image' => 'slide.jpg',
        'code' => 'slide-'.uniqid(),
        'sort_order' => 1,
        'status' => 1,
    ], $attributes));
    DB::table('banner_translation')->insert(['banner_id' => $banner->id, 'locale' => 'en', 'title' => 'Title '.$banner->code, 'content' => 'Caption']);

    return $banner;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bannerForm(BannerGroup $group, array $overrides = []): array
{
    return array_merge([
        'group_id' => $group->id,
        'code' => 'form-'.uniqid(),
        'sort_order' => 1,
        'status' => 'on',
        'en' => ['title' => 'Mandir', 'content' => 'Kuldevi Mataji'],
    ], $overrides);
}

beforeEach(function () {
    Storage::fake('public');
    $this->seed(HomeSliderGroupSeeder::class);
    $this->slider = BannerGroup::where('code', 'home-slider')->firstOrFail();
    $this->other = BannerGroup::create(['code' => 'promo', 'status' => 1, 'sort_order' => 2]);
});

it('seeds the home-slider group once with one en translation', function () {
    $this->seed(HomeSliderGroupSeeder::class);

    expect(BannerGroup::where('code', 'home-slider')->count())->toBe(1)
        ->and(DB::table('banner_group_translation')->where('banner_group_id', $this->slider->id)->where('locale', 'en')->count())->toBe(1);
});

it('returns only enabled banners of an enabled group, in order', function () {
    makeBanner($this->slider, ['code' => 'b', 'sort_order' => 2]);
    makeBanner($this->slider, ['code' => 'a', 'sort_order' => 1]);
    makeBanner($this->slider, ['code' => 'off', 'status' => 2]);
    makeBanner($this->other, ['code' => 'other']);

    $slides = app(BannerGroupRepository::class)->getSlidesForGroup('home-slider', 'en');

    expect($slides->pluck('code')->all())->toBe(['a', 'b']);
});

it('returns nothing when the group is disabled', function () {
    makeBanner($this->slider);
    $this->slider->update(['status' => 2]);

    expect(app(BannerGroupRepository::class)->getSlidesForGroup('home-slider', 'en'))->toBeEmpty();
});

it('leaves getBannersByGroup output unchanged', function () {
    makeBanner($this->slider, ['code' => 'a']);
    makeBanner($this->slider, ['code' => 'off', 'status' => 2]);

    $result = app(BannerGroupRepository::class)->getBannersByGroup('home-slider', 'en');

    expect($result)->toBeArray()->and($result)->toHaveCount(1);
});

it('stores a large home-slider upload at 1920x900 with a thumbnail', function () {
    actingAsAdmin();

    $this->post(route('admin.banner.store'), bannerForm($this->slider, ['image' => UploadedFile::fake()->image('big.jpg', 4000, 3000)]))
        ->assertRedirect();

    $banner = Banner::where('group_id', $this->slider->id)->firstOrFail();
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get('banner/'.$banner->image));
    expect([$width, $height])->toBe([1920, 900]);
    Storage::disk('public')->assertExists('banner/thumbnails/'.$banner->image);
});

it('rejects a home-slider upload over 5 MB or of the wrong type', function () {
    actingAsAdmin();

    $this->post(route('admin.banner.store'), bannerForm($this->slider, ['image' => UploadedFile::fake()->image('big.jpg', 800, 400)->size(6000)]))
        ->assertSessionHasErrors('image');
    $this->post(route('admin.banner.store'), bannerForm($this->slider, ['image' => UploadedFile::fake()->create('a.gif', 10, 'image/gif')]))
        ->assertSessionHasErrors('image');

    expect(Banner::count())->toBe(0);
});

it('removes the old files when a home-slider image is replaced', function () {
    actingAsAdmin();
    $this->post(route('admin.banner.store'), bannerForm($this->slider, ['image' => UploadedFile::fake()->image('a.jpg', 2000, 1000)]))->assertRedirect();
    $banner = Banner::firstOrFail();
    $old = $banner->image;

    $this->put(route('admin.banner.update', $banner->id), bannerForm($this->slider, [
        'code' => $banner->code,
        'image' => UploadedFile::fake()->image('b.jpg', 2000, 1000),
    ]))->assertRedirect();

    Storage::disk('public')->assertMissing('banner/'.$old);
    Storage::disk('public')->assertMissing('banner/thumbnails/'.$old);
    Storage::disk('public')->assertExists('banner/'.$banner->fresh()->image);
});

it('keeps the old image rules for other groups', function () {
    actingAsAdmin();

    $this->post(route('admin.banner.store'), bannerForm($this->other, ['image' => UploadedFile::fake()->image('big.jpg', 4000, 3000)]))
        ->assertRedirect();

    $banner = Banner::where('group_id', $this->other->id)->firstOrFail();
    [$width] = getimagesizefromstring(Storage::disk('public')->get('banner/'.$banner->image));
    expect($width)->toBe(4000);
});

it('shows the sort page and saves a new slide order', function () {
    actingAsAdmin();
    $a = makeBanner($this->slider, ['sort_order' => 1]);
    $b = makeBanner($this->slider, ['sort_order' => 2]);

    $this->get(route('admin.banner.sort'))->assertOk()->assertSee('Title '.$a->code);
    $this->post(route('admin.banner.sort.save'), ['order' => [$b->id, $a->id]])->assertOk();

    expect($b->fresh()->sort_order)->toBe(1)->and($a->fresh()->sort_order)->toBe(2);
});

it('refuses to reorder a banner from another group', function () {
    actingAsAdmin();
    $a = makeBanner($this->slider);
    $foreign = makeBanner($this->other);

    $this->postJson(route('admin.banner.sort.save'), ['order' => [$a->id, $foreign->id]])->assertStatus(422);
});

it('needs the edit permission to reorder', function () {
    actingAsAdmin(['admin.dashboard.index']);

    $this->get(route('admin.banner.sort'))->assertForbidden();
});

it('gives both forms the home-slider size limit for the browser check', function () {
    actingAsAdmin();
    $banner = makeBanner($this->slider);

    foreach ([route('admin.banner.create'), route('admin.banner.edit', $banner->id)] as $url) {
        $this->get($url)->assertOk()
            ->assertSee("var homeSliderGroupId = '{$this->slider->id}'", false)
            ->assertSee('var homeSliderMaxMb = 5;', false)
            ->assertSee('var maxImageSize = bannerMaxImageSize();', false)
            // The title check accepts Gujarati, not only English letters.
            ->assertSee('/\p{L}/u.test(value)', false);
    }
});
