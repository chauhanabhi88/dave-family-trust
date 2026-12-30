<?php

use Illuminate\Support\Facades\Route;
use Modules\Contact\Database\Seeders\ContactMenuSeeder;
use Modules\Donation\Database\Seeders\DonationMenuSeeder;
use Modules\Gallery\Database\Seeders\GalleryMenuSeeder;
use Modules\Management\Database\Seeders\ManagementMenuSeeder;
use Modules\Member\Database\Seeders\MemberMenuSeeder;
use Modules\Menu\Database\Seeders\MenuTableSeeder;
use Modules\Menu\Database\Seeders\TrustSidebarSeeder;
use Modules\Menu\Models\Menu;
use Modules\Menu\Repositories\MenuRepository;
use Modules\Role\Database\Seeders\TrustRolesSeeder;
use Modules\Role\Models\Role;
use Modules\User\Models\User;
use Modules\Website\Database\Seeders\WebsiteMenuSeeder;

const MODULE_MENUS = [
    WebsiteMenuSeeder::class, ManagementMenuSeeder::class, MemberMenuSeeder::class, GalleryMenuSeeder::class,
    DonationMenuSeeder::class, ContactMenuSeeder::class,
];

beforeEach(function () {
    (new MenuTableSeeder)->run();
    $this->seed(MODULE_MENUS);
    $this->before = Menu::count();
    $this->seed(TrustSidebarSeeder::class);
});

function topLevel(): array
{
    return Menu::where('parent_id', 0)->where('status', config('core.enabled'))->orderBy('sort_order')->pluck('label')->all();
}

function childLabels(string $group): array
{
    $id = Menu::where('label', $group)->where('parent_id', 0)->value('id');

    return Menu::where('parent_id', $id)->where('status', config('core.enabled'))->orderBy('sort_order')->pluck('label')->all();
}

/**
 * The sidebar as a user with this role gets it, reduced to its texts.
 */
function sidebarFor(string $slug): string
{
    $user = User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
    test()->actingAs($user);

    preg_match_all('/menu-title">([^<]*)</', (string) app(MenuRepository::class)->getMenu(), $matches);

    return '|'.implode('|', $matches[1]).'|';
}

it('puts the groups in the planned order', function () {
    expect(topLevel())->toBe([
        'Dashboard', 'Home Page', 'Management', 'Members', 'Donations', 'Pages', 'Gallery', 'Contact', 'Settings', 'Admin Users', 'System',
    ])->and(Menu::where('label', 'Members')->where('parent_id', 0)->value('icon'))->not->toBeEmpty()
        ->and(childLabels('Home Page')[0])->toBe('Slider Images')
        ->and(childLabels('System'))->toContain('Mail Templates', 'Mail Log', 'Banners', 'Menu')
        ->and(childLabels('Admin Users'))->toContain('Admin List', 'Roles');
});

it('hides what the Trust does not use and deletes nothing', function () {
    expect(Menu::whereIn('link', ['admin.customer.group.index', 'admin.customer.group.create', 'admin.customerLog.index', 'admin.blog_post.index'])->pluck('status')->unique()->all())
        ->toBe([(int) config('core.disabled')])
        ->and(Menu::where('label', 'Slider Images')->value('status'))->toBe((int) config('core.enabled'))
        ->and(Menu::whereIn('link', ['admin.block.index', 'admin.banner.create'])->pluck('status')->unique()->all())->toBe([(int) config('core.disabled')])
        ->and(Menu::whereIn('link', ['admin.customerloginlog.index', 'admin.bannergroup.index'])->pluck('status')->unique()->all())->toBe([(int) config('core.enabled')])
        ->and(Menu::count())->toBe($this->before + 1);
});

it('changes nothing on a second run, or when the module seeders run again', function () {
    $snapshot = fn () => Menu::orderBy('id')->get(['id', 'parent_id', 'label', 'link', 'sort_order', 'status'])->toArray();
    $before = $snapshot();

    $this->seed(TrustSidebarSeeder::class);
    expect($snapshot())->toBe($before);

    $this->seed(MODULE_MENUS);
    expect($snapshot())->toBe($before);
});

it('only links to screens that exist', function () {
    // Walk down from the enabled top rows: a hidden group hides everything under it.
    $links = [];
    $walk = function (int $parent) use (&$walk, &$links) {
        foreach (Menu::where('parent_id', $parent)->where('status', config('core.enabled'))->get() as $row) {
            if (filled($row->link)) {
                $links[] = $row->link;
            }
            $walk($row->id);
        }
    };
    $walk(0);

    expect(array_values(array_filter($links, fn (string $link) => ! str_starts_with($link, 'http') && ! Route::has($link))))->toBe([]);
});

it('shows a Committee Editor only the content screens', function () {
    $this->seed(TrustRolesSeeder::class);

    $sidebar = sidebarFor('committee_editor');

    expect($sidebar)->toContain('|Dashboard|', '|Home Page|', '|Welcome Message|', '|Slider Images|', '|Student Corner|', '|Management|', '|Pages|', '|Gallery|', '|Contact|')
        ->not->toContain('|Donations|')
        ->not->toContain('|Advertisements|')
        ->not->toContain('|Members|')
        ->not->toContain('|Settings|')
        ->not->toContain('|Admin Users|')
        ->not->toContain('|System|');
});

it('shows the Trust Admin members, donations, settings and accounts', function () {
    Role::create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => '[]']);
    $this->seed(TrustRolesSeeder::class);

    expect(sidebarFor('admin'))->toContain('|Home Page|', '|Advertisements|', '|Members|', '|Donations|', '|Settings|', '|Admin Users|')
        ->not->toContain('|Cron Jobs|')
        ->not->toContain('|Modules|');
});

it('drops the Add rows and single-screen groups without re-creating any row', function () {
    expect(childLabels('Gallery'))->toBe(['Albums'])
        ->and(childLabels('Pages'))->toBe(['All Pages'])
        ->and(childLabels('Admin Users'))->toContain('Admin List', 'Roles')->not->toContain('Add Admin');

    foreach (['admin.role.index' => 'Admin Users', 'admin.mail.index' => 'System', 'admin.mail_log.index' => 'System', 'admin.menu.index' => 'System'] as $link => $group) {
        expect(Menu::find(Menu::where('link', $link)->value('parent_id'))->label)->toBe($group);
    }
});

it('gives every visible screen an icon and keeps one chosen by hand', function () {
    $visible = fn (int $parent) => Menu::where('parent_id', $parent)->where('status', config('core.enabled'))->get();

    foreach ($visible(0) as $top) {
        expect($top->icon)->not->toBeEmpty("{$top->label} has no icon");

        foreach ($visible($top->id)->filter(fn (Menu $row) => filled($row->link)) as $row) {
            expect($row->icon)->not->toBeEmpty("{$row->label} has no icon");
        }
    }

    Menu::where('link', 'admin.page.index')->update(['icon' => 'fas fa-star']);
    $this->seed(TrustSidebarSeeder::class);

    expect(Menu::where('link', 'admin.page.index')->value('icon'))->toBe('fas fa-star');
});
