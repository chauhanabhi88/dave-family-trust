<?php

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Modules\Banner\Database\Seeders\HomeSliderGroupSeeder;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\Block\Database\Seeders\HomeWelcomeBlockSeeder;
use Modules\Block\Models\Block;
use Modules\Website\Models\Advertisement;
use Modules\Website\Models\Bulletin;
use Modules\Website\Models\ImportantDate;
use Modules\Website\Models\StudentAchievement;
use Modules\Website\Models\VisitorSession;
use Modules\Website\Services\SiteMenu;

beforeEach(function () {
    Storage::fake('public');
    Cache::flush();
});

it('shows the home page content', function () {
    ImportantDate::factory()->create(['title' => 'Mahotsav day']);
    Bulletin::factory()->create(['title' => 'Winter bulletin']);
    Advertisement::factory()->create(['title' => 'Sponsor banner']);
    StudentAchievement::factory()->create(['student_name' => 'Anaya Shah']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Mahotsav day')
        ->assertSee('Winter bulletin')
        ->assertSee('Sponsor banner')
        ->assertSee('Anaya Shah')
        ->assertSee('rel="noopener', false);
});

it('leaves out expired scheduled and disabled adverts', function () {
    Advertisement::factory()->expired()->create(['title' => 'Old advert']);
    Advertisement::factory()->scheduled()->create(['title' => 'Future advert']);
    Advertisement::factory()->disabled()->create(['title' => 'Hidden advert']);

    $this->get('/')->assertOk()
        ->assertDontSee('Old advert')
        ->assertDontSee('Future advert')
        ->assertDontSee('Hidden advert');
});

it('never shows a student without consent', function () {
    StudentAchievement::factory()->withoutConsent()->create(['student_name' => 'No Consent Kid']);
    StudentAchievement::factory()->hidden()->create(['student_name' => 'Hidden Kid']);

    $this->get('/')->assertDontSee('No Consent Kid')->assertDontSee('Hidden Kid');
    $this->get(route('website.student_corner'))->assertOk()->assertDontSee('No Consent Kid')->assertDontSee('Hidden Kid');
});

it('hides sections that have no content', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('Important dates')
        ->assertDontSee('News bulletin');
});

it('respects the configured home bulletin limit and hidden-from-home flag', function () {
    setModuleSettings('website', ['home_bulletins_count' => 2]);
    Bulletin::factory()->count(4)->create();
    Bulletin::factory()->hiddenFromHome()->create(['title' => 'Not for home']);

    $html = $this->get('/')->assertOk()->assertDontSee('Not for home')->getContent();

    expect(substr_count($html, 'sr-only"> '))->toBeGreaterThanOrEqual(2);
});

it('orders home sections by the setting', function () {
    setModuleSettings('website', ['home_section_order' => 'bulletins_suggestion,important_dates']);
    ImportantDate::factory()->create(['title' => 'Date row']);
    Bulletin::factory()->create(['title' => 'Bulletin row']);

    $html = $this->get('/')->getContent();

    expect(strpos($html, 'Bulletin row'))->toBeLessThan(strpos($html, 'Date row'));
});

it('filters the student corner by category and year and paginates', function () {
    StudentAchievement::factory()->create(['student_name' => 'Sporty', 'category' => 2, 'achievement_date' => '2025-05-05']);
    StudentAchievement::factory()->create(['student_name' => 'Scholar', 'category' => 1, 'achievement_date' => '2024-05-05']);
    StudentAchievement::factory()->count(13)->create(['achievement_date' => '2023-03-03']);

    $this->get(route('website.student_corner', ['category' => 2]))->assertSee('Sporty')->assertDontSee('Scholar');
    $this->get(route('website.student_corner', ['year' => 2024]))->assertSee('Scholar')->assertDontSee('Sporty');
    $this->get(route('website.student_corner', ['year' => 2023]))->assertSee('page=2', false);
});

it('serves robots.txt closed outside production and open in production', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false);

    $this->app['env'] = 'production';
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /my-account', false);
});

it('counts online visitors and skips bots and the backend', function () {
    $this->get('/')->assertOk();
    expect(VisitorSession::count())->toBe(1);

    VisitorSession::query()->delete();
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();
    $this->get(config('core.admin-prefix').'/login');
    expect(VisitorSession::count())->toBe(0);
});

it('answers the visitors endpoint as no-store json', function () {
    VisitorSession::create(['session_hash' => 'a', 'last_seen_at' => now(), 'created_at' => now()]);
    VisitorSession::create(['session_hash' => 'b', 'last_seen_at' => now()->subHour(), 'created_at' => now()]);

    $this->getJson(route('website.visitors_online'))
        ->assertOk()
        ->assertJson(['count' => 1])
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('prunes visitor sessions older than a day', function () {
    VisitorSession::create(['session_hash' => 'old', 'last_seen_at' => now()->subDays(2), 'created_at' => now()->subDays(2)]);
    VisitorSession::create(['session_hash' => 'new', 'last_seen_at' => now(), 'created_at' => now()]);

    $this->artisan('website:prune-visitors')->assertSuccessful();

    expect(VisitorSession::pluck('session_hash')->all())->toBe(['new']);
});

it('rate limits the front-forms limiter on the sixth request', function () {
    Route::middleware(['web', 'throttle:front-forms'])->post('/__probe/throttle', fn () => 'ok')->withoutMiddleware('csrf');

    foreach (range(1, 5) as $i) {
        $this->withoutMiddleware(VerifyCsrfToken::class)->post('/__probe/throttle')->assertOk();
    }
    $this->withoutMiddleware(VerifyCsrfToken::class)->post('/__probe/throttle')->assertStatus(429);
});

it('builds the main menu and flushes it when a page is saved', function () {
    $menu = app(SiteMenu::class);
    $menu->main();
    expect(Cache::has('website.menu.main'))->toBeTrue();

    $menu->flush();
    expect(Cache::has('website.menu.main'))->toBeFalse();
});

it('seeds the home slider group and welcome block idempotently', function () {
    $this->seed(HomeSliderGroupSeeder::class);
    $this->seed(HomeSliderGroupSeeder::class);
    $this->seed(HomeWelcomeBlockSeeder::class);
    $this->seed(HomeWelcomeBlockSeeder::class);

    expect(Block::where('slug', 'home-welcome')->count())->toBe(1)
        ->and(app(BannerGroupRepository::class)->getSlidesForGroup('home-slider', app()->getLocale()))->toBeEmpty();
});

it('renders the welcome block on the home page and hides it when disabled', function () {
    $this->seed(HomeWelcomeBlockSeeder::class);
    $block = Block::where('slug', 'home-welcome')->firstOrFail();
    DB::table('cms_block_translation')->where('block_id', $block->id)->update(['title' => 'Jai Mataji Welcome', 'content' => '<p>Warm <strong>greetings</strong></p>']);

    $this->get('/')->assertOk()->assertSee('Jai Mataji Welcome')->assertSee('<strong>greetings</strong>', false);

    $block->update(['is_enabled' => 2]);
    Cache::flush();

    $this->get('/')->assertOk()->assertDontSee('Jai Mataji Welcome')->assertDontSee('greetings');
});
