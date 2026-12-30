<?php

namespace Modules\Menu\Database\Seeders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;

/**
 * The final grouping of the admin sidebar. Run by hand after the module menu seeders:
 * `php artisan module:seed Menu --class=TrustSidebarSeeder`.
 *
 * Rows are found by the route they link to (ids differ between installs), moved or hidden, and
 * never deleted, so the menu editor can undo any of it. Module menu seeders can be run again
 * afterwards.
 */
class TrustSidebarSeeder extends Seeder
{
    /**
     * Screens the Trust does not use: the row and, for a group, everything under it.
     *
     * @var list<string>
     */
    protected array $hiddenLinks = [
        'admin.customer.group.index',
        'admin.customer.group.create',
        'admin.customerLog.index',
    ];

    /**
     * "Add …" rows. Every list screen has its own Add button, so these only lengthen the menu.
     *
     * @var list<string>
     */
    protected array $addLinks = [
        'admin.page.create', 'admin.user.create', 'admin.role.create', 'admin.gallery_album.create',
        'admin.mail.create', 'admin.menu.create', 'admin.language.create', 'admin.cron.create',
        'admin.bannergroup.create',
    ];

    /**
     * Groups that held a single screen: the screen takes the group's place and name.
     *
     * @var array<string, string>
     */
    protected array $flattened = [
        'admin.role.index' => 'Roles',
        'admin.mail.index' => 'Mail Templates',
        'admin.mail_log.index' => 'Mail Log',
        'admin.menu.index' => 'Menu',
    ];

    /**
     * Given only to a row that has no icon, so one chosen in the menu editor stays.
     *
     * @var array<string, string>
     */
    protected array $icons = [
        'admin.website.welcome' => 'fas fa-handshake',
        'admin.important_date.index' => 'fas fa-calendar-alt',
        'admin.bulletin.index' => 'fas fa-bullhorn',
        'admin.advertisement.index' => 'fas fa-ad',
        'admin.student_corner.index' => 'fas fa-user-graduate',
        'admin.past_chairman.index' => 'fas fa-history',
        'admin.trustee.index' => 'fas fa-user-tie',
        'admin.committee.index' => 'fas fa-sitemap',
        'admin.committee_member.index' => 'fas fa-id-badge',
        'admin.customer.deletedCustomer' => 'fas fa-user-slash',
        'admin.customerloginlog.index' => 'fas fa-sign-in-alt',
        'admin.donation.index' => 'fas fa-hourglass-half',
        'admin.donation.all' => 'fas fa-list',
        'admin.donor_story.index' => 'fas fa-quote-left',
        'admin.donation.integrity' => 'fas fa-shield-alt',
        'admin.page.index' => 'fas fa-copy',
        'admin.gallery_album.index' => 'fas fa-photo-video',
        'admin.contact.index' => 'fas fa-comment-dots',
        'admin.suggestion.index' => 'fas fa-lightbulb',
        'admin.user.index' => 'fas fa-user-cog',
        'admin.role.index' => 'fas fa-key',
        'admin.deleted_user.index' => 'fas fa-user-times',
        'admin.module.index' => 'fas fa-puzzle-piece',
        'admin.cron.index' => 'fas fa-clock',
        'admin.schedule.index' => 'fas fa-calendar-check',
        'admin.language.index' => 'fas fa-language',
        'admin.translation.index' => 'fas fa-exchange-alt',
        'admin.country.index' => 'fas fa-globe',
        'admin.mail.index' => 'fas fa-envelope-open-text',
        'admin.mail_log.index' => 'fas fa-inbox',
        'admin.bannergroup.index' => 'fas fa-layer-group',
        'admin.menu.index' => 'fas fa-bars',
    ];

    public function run(): void
    {
        $system = $this->system();

        $this->moveUnderSystem($system);
        $this->pagesAndAccounts();
        $this->sliderImages();
        $this->orderTopLevel($system);
        $this->hide();
        $this->tidy($system);
    }

    /**
     * Shorter lists, plain names and an icon on every row. Rows are moved, never re-created,
     * because the grid column settings belong to their ids.
     */
    protected function tidy(Menu $system): void
    {
        Menu::whereIn('link', $this->addLinks)->update(['status' => config('core.disabled')]);

        foreach ($this->flattened as $link => $label) {
            $this->flatten($link, $label);
        }

        Menu::where('link', 'admin.page.index')->where('label', 'List')->update(['label' => 'All Pages']);
        $system->update(['icon' => $system->icon ?: 'fas fa-tools']);

        foreach ($this->icons as $link => $icon) {
            $this->iconFor(Menu::where('link', $link), $icon);
        }

        // The groups under System are found by a screen they hold.
        foreach (['admin.cron.index' => 'fas fa-clock', 'admin.language.index' => 'fas fa-language', 'admin.bannergroup.index' => 'fas fa-images'] as $link => $icon) {
            $group = $this->groupOf($link);

            if ($group && $group->id !== $system->id) {
                $this->iconFor(Menu::whereKey($group->id), $icon);
            }
        }
    }

    /**
     * @param  Builder<Menu>  $rows
     */
    protected function iconFor(Builder $rows, string $icon): void
    {
        $rows->where(fn ($query) => $query->whereNull('icon')->orWhere('icon', ''))->update(['icon' => $icon]);
    }

    protected function flatten(string $link, string $label): void
    {
        $row = Menu::where('link', $link)->first();
        $group = $row ? Menu::find($row->parent_id) : null;

        // Only a group named after its one screen; "Admin Users" and "System" hold several.
        if (! $group || $group->label !== $label) {
            return;
        }

        $row->update(['parent_id' => $group->parent_id, 'label' => $label, 'sort_order' => $group->sort_order]);

        if (! Menu::where('parent_id', $group->id)->where('status', config('core.enabled'))->exists()) {
            $group->update(['status' => config('core.disabled')]);
        }
    }

    /**
     * Screens only the developer or the master admin needs go out of the way.
     */
    protected function moveUnderSystem(Menu $system): void
    {
        $order = 20;

        foreach (['admin.mail.index', 'admin.mail_log.index', 'admin.banner.index', 'admin.menu.index'] as $link) {
            $group = $this->groupOf($link);

            if ($group && $group->id !== $system->id && $group->parent_id !== $system->id) {
                $former = Menu::find($group->parent_id);
                $group->update(['parent_id' => $system->id, 'sort_order' => $order]);
                $this->hideIfEmpty($former);
            }

            $order++;
        }
    }

    /**
     * "Pages" and "Admin Users" become their own top-level groups, with Roles inside the latter.
     */
    protected function pagesAndAccounts(): void
    {
        if ($pages = $this->groupOf('admin.page.index')) {
            $former = Menu::find($pages->parent_id);
            $pages->update(['parent_id' => 0, 'label' => 'Pages', 'icon' => $pages->icon ?: 'fas fa-file-alt']);
            $this->hideIfEmpty($former);
        }

        $admins = $this->groupOf('admin.user.index');

        if (! $admins) {
            return;
        }

        $admins->update(['parent_id' => 0, 'label' => 'Admin Users', 'icon' => $admins->icon ?: 'fas fa-user-shield']);

        $roles = $this->groupOf('admin.role.index');

        if ($roles && $roles->id !== $admins->id) {
            $roles->update(['parent_id' => $admins->id, 'sort_order' => 5]);
        }
    }

    /**
     * The home page slider is edited from "Home Page", next to the rest of the home page. The row
     * under Banners stays, because it is the one the grid columns are configured against.
     */
    protected function sliderImages(): void
    {
        $home = $this->topGroup('Home Page');

        if (! $home) {
            return;
        }

        Menu::updateOrCreate(['link' => 'admin.banner.index', 'parent_id' => $home->id], [
            'label' => 'Slider Images', 'link_target' => 2, 'icon' => 'fas fa-images', 'is_system' => 2,
            'sort_order' => 0, 'status' => config('core.enabled'),
        ]);
    }

    protected function orderTopLevel(Menu $system): void
    {
        $settings = Menu::where('link', 'admin.settings.index')->first();
        $settings?->update(['parent_id' => 0, 'icon' => $settings->icon ?: 'fas fa-cog']);
        $members = $this->groupOf('admin.member.index') ?? $this->groupOf('admin.customer.index');
        $members?->update(['icon' => $members->icon ?: 'fas fa-user-friends']);

        $rows = [
            0 => Menu::where('link', 'admin.dashboard.index')->first(),
            1 => $this->topGroup('Home Page'),
            2 => $this->topGroup('Management'),
            3 => $members,
            4 => $this->groupOf('admin.donation.index'),
            5 => $this->groupOf('admin.page.index'),
            6 => $this->groupOf('admin.gallery_album.index'),
            7 => $this->groupOf('admin.contact.index'),
            9 => $settings,
            10 => $this->groupOf('admin.user.index'),
            99 => $system,
        ];

        foreach ($rows as $order => $row) {
            $row?->update(['sort_order' => $order]);
        }
    }

    protected function hide(): void
    {
        $rows = Menu::whereIn('link', $this->hiddenLinks)->get();

        // "Welcome Message" and "Slider Images" on the Home Page replace the raw block and banner
        // lists. A content editor holds their permissions, so left under System they would show
        // that editor a System menu. Banner groups stay.
        if ($banners = $this->groupOf('admin.banner.index')) {
            $rows = $rows->concat(Menu::where('parent_id', $banners->id)->whereIn('link', ['admin.banner.index', 'admin.banner.create'])->get());
        }

        foreach (['admin.blog_post.index', 'admin.attribute.index', 'admin.block.index'] as $link) {
            if ($group = $this->groupOf($link)) {
                $rows->push($group);
            }
        }

        foreach ($rows as $row) {
            // A group holding other things as well is not one of ours to hide.
            if ($row->label === 'System') {
                continue;
            }

            $row->update(['status' => config('core.disabled')]);
            Menu::where('parent_id', $row->id)->update(['status' => config('core.disabled')]);

            $parent = Menu::find($row->parent_id);

            // A group left with nothing to show would be an empty entry.
            if ($parent && ! Menu::where('parent_id', $parent->id)->where('status', config('core.enabled'))->exists()) {
                $parent->update(['status' => config('core.disabled')]);
            }
        }
    }

    protected function system(): Menu
    {
        return $this->topGroup('System') ?? Menu::create([
            'label' => 'System', 'parent_id' => 0, 'link' => null, 'link_target' => 2, 'icon' => 'fas fa-cogs',
            'is_system' => 2, 'sort_order' => 99, 'status' => config('core.enabled'),
        ]);
    }

    protected function topGroup(string $label): ?Menu
    {
        return Menu::where('label', $label)->where('parent_id', 0)->first();
    }

    /**
     * The group holding the screen with this route name, hidden or not. The Home Page's "Slider Images" copy of
     * the banner link is passed over.
     */
    protected function groupOf(string $link): ?Menu
    {
        $homeId = $this->topGroup('Home Page')?->id;

        $parentId = Menu::where('link', $link)
            ->when($homeId, fn ($query) => $query->where('parent_id', '!=', $homeId))
            ->orderBy('id')
            ->value('parent_id');

        return $parentId ? Menu::find($parentId) : null;
    }

    /**
     * A group whose screens have all moved elsewhere would show as an empty entry.
     */
    protected function hideIfEmpty(?Menu $group): void
    {
        if ($group && ! Menu::where('parent_id', $group->id)->exists()) {
            $group->update(['status' => config('core.disabled')]);
        }
    }
}
