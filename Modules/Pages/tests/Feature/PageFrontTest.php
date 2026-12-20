<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Block\Models\Block;
use Modules\Pages\Database\Seeders\TrustPagesSeeder;
use Modules\Pages\Models\Pages;

beforeEach(function () {
    Cache::flush();
});

it('shows a knowledge page in Gujarati with a download button', function () {
    $page = Pages::factory()->knowledge()->withPdf(1258291)->create(['slug' => 'our-history', 'pdf_label' => null]);
    DB::table('pages_translation')->where('page_id', $page->id)->update(['body' => '<p>અમારો ઇતિહાસ</p>']);

    $response = $this->get('/knowledge/our-history')->assertOk();

    $response->assertSee('lang="gu"', false)
        ->assertSee('અમારો ઇતિહાસ', false)
        ->assertSee('Download File')
        ->assertSee('PDF · 1.2 MB', false)
        ->assertSee($page->pdf_url, false);
});

it('uses the custom pdf label', function () {
    Pages::factory()->knowledge()->withPdf()->create(['slug' => 'naivadya', 'pdf_label' => 'Get the booklet']);

    $this->get('/knowledge/naivadya')->assertOk()->assertSee('Get the booklet');
});

it('returns 404 for a general, policy or disabled page under /knowledge', function () {
    Pages::factory()->create(['slug' => 'general-page']);
    Pages::factory()->policy()->create(['slug' => 'privacy']);
    Pages::factory()->knowledge()->disabled()->create(['slug' => 'hidden-one']);

    $this->get('/knowledge/general-page')->assertNotFound();
    $this->get('/knowledge/privacy')->assertNotFound();
    $this->get('/knowledge/hidden-one')->assertNotFound();
    $this->get('/knowledge/nothing-here')->assertNotFound();
});

it('redirects a knowledge slug at the root to /knowledge permanently', function () {
    Pages::factory()->knowledge()->create(['slug' => 'our-history']);

    $this->get('/our-history')->assertStatus(301)->assertRedirect(route('pages.knowledge', ['slug' => 'our-history']));
});

it('still renders a general page at /{slug}', function () {
    $page = Pages::factory()->create(['slug' => 'about-us']);
    DB::table('pages_translation')->where('page_id', $page->id)->update(['title' => 'About the Trust', 'body' => '<p>Plain body</p>', 'meta_title' => 'Meta About']);

    $this->get('/about-us')->assertOk()->assertSee('About the Trust')->assertSee('Plain body')->assertSee('Meta About')->assertDontSee('<article lang="gu"', false);
});

it('replaces block placeholders in the page body', function () {
    $block = Block::create(['slug' => 'greeting', 'is_enabled' => 1]);
    DB::table('cms_block_translation')->insert(['block_id' => $block->id, 'locale' => 'en', 'title' => 'g', 'content' => 'Block says hello', 'created_at' => now(), 'updated_at' => now()]);
    $page = Pages::factory()->create(['slug' => 'with-block']);
    DB::table('pages_translation')->where('page_id', $page->id)->update(['body' => '<p>##block::greeting##</p>']);

    $this->get('/with-block')->assertOk()->assertSee('Block says hello');
});

it('returns a styled 404 for an unknown or disabled slug', function () {
    Pages::factory()->disabled()->create(['slug' => 'switched-off']);

    $this->get('/does-not-exist')->assertNotFound()->assertSee("couldn't find that page", false)->assertSee('Skip to content');
    $this->get('/switched-off')->assertNotFound();
});

it('renders the 429 page and the 500 and 503 views without the database', function () {
    $this->get('/')->assertOk();

    expect(view('pages::errors.429')->render())->toContain('Too many attempts');

    DB::flushQueryLog();
    DB::enableQueryLog();

    expect(view('pages::errors.500')->render())->toContain('Something went wrong')
        ->and(view('pages::errors.503')->render())->toContain('back soon')
        ->and(DB::getQueryLog())->toBeEmpty();
});

it('shows a new knowledge page in the menu and quick links straight after saving', function () {
    $page = Pages::factory()->knowledge()->create(['slug' => 'kuldevi-stuti', 'show_in_menu' => 1, 'show_in_quick_links' => 1]);
    DB::table('pages_translation')->where('page_id', $page->id)->update(['title' => 'Kuldevi Stuti']);
    Cache::flush();

    $this->get('/')->assertOk()->assertSee('/knowledge/kuldevi-stuti', false)->assertSee('Kuldevi Stuti');

    $page->update(['show_in_menu' => 2, 'show_in_quick_links' => 2]);

    $this->get('/')->assertOk()->assertDontSee('/knowledge/kuldevi-stuti', false);
});

it('seeds seven pages and keeps an edited body when run again', function () {
    $this->seed(TrustPagesSeeder::class);
    expect(Pages::count())->toBe(7);

    $history = Pages::where('slug', 'our-history')->firstOrFail();
    DB::table('pages_translation')->where('page_id', $history->id)->update(['body' => '<p>Edited by the Trust</p>']);
    $history->update(['status' => 2]);

    $this->seed(TrustPagesSeeder::class);

    expect(Pages::count())->toBe(7)
        ->and(DB::table('pages_translation')->where('page_id', $history->id)->value('body'))->toBe('<p>Edited by the Trust</p>')
        ->and($history->fresh()->status)->toBe(2)
        ->and(Pages::where('slug', 'refund-cancellation-policy')->value('status'))->toBe(2)
        ->and(Pages::where('slug', 'mataji-ni-aarti')->first()->show_in_quick_links)->toBe(1);
});

it('registers the catch-all after the knowledge route', function () {
    $names = collect(app('router')->getRoutes()->getRoutes())->map(fn ($route) => $route->getName())->values();

    expect($names->search('page'))->toBeGreaterThan($names->search('pages.knowledge'))
        ->and($names->search('page'))->toBeGreaterThan($names->search('homepage'));
});
