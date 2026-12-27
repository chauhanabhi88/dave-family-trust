<?php

namespace Modules\Website\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Website\Support\ModuleCheck;
use Throwable;

/**
 * The public site's navigation, built in code (the `menu` table is the backend sidebar only).
 *
 * Data that changes (knowledge pages, committees) is cached under four fixed keys, so a flush
 * works on the `database` cache store, which cannot flush by tag. Links are stored as relative
 * paths, so one cached copy serves every host name.
 *
 * Item shape (what Theme's SiteLayoutData expects): label, url, routes (active patterns),
 * children (list of items or ['heading' => ...]) and cta.
 */
class SiteMenu
{
    public const KEY_MAIN = 'website.menu.main';

    public const KEY_KNOWLEDGE = 'website.menu.knowledge';

    public const KEY_QUICK = 'website.menu.quick';

    public const KEY_COMMITTEES = 'website.menu.committees';

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return [self::KEY_MAIN, self::KEY_KNOWLEDGE, self::KEY_QUICK, self::KEY_COMMITTEES];
    }

    public static function flush(): void
    {
        foreach (self::keys() as $key) {
            Cache::forget($key);
        }
    }

    /**
     * The main menu in the approved order: Home, Management, Members, Knowledge, Gallery,
     * Contact Us, then the orange Donation button.
     *
     * @return list<array<string, mixed>>
     */
    public function main(): array
    {
        return Cache::rememberForever(self::KEY_MAIN, function () {
            $management = [
                // ['label' => 'Past Chairmen', 'url' => $this->url('management.past_chairmen'), 'routes' => ['management.past_chairmen']],
                ['label' => 'Board of Trustees', 'url' => $this->url('management.trustees'), 'routes' => ['management.trustees']],
            ];

            $committees = $this->committees();
            if ($committees->isNotEmpty()) {
                $management[] = ['heading' => 'Committee'];
                foreach ($committees as $committee) {
                    $management[] = ['label' => $committee['name'], 'url' => $committee['url'], 'routes' => [], 'nested' => true];
                }
            }

            $menu = [['label' => 'Home', 'url' => '/', 'routes' => ['homepage']]];

            // The group only exists while the Management module is on.
            if (ModuleCheck::enabled('Management')) {
                $menu[] = ['label' => 'Management', 'url' => '#', 'routes' => ['management.*'], 'children' => $management];
            }

            $menu[] = ['label' => 'Members', 'url' => $this->url('member.directory'), 'routes' => ['member.directory', 'member.profile']];

            $knowledge = $this->knowledgeLinks();
            if ($knowledge->isNotEmpty()) {
                $menu[] = [
                    'label' => 'Knowledge',
                    'url' => '#',
                    'routes' => ['pages.knowledge'],
                    'children' => $knowledge->map(fn ($link) => ['label' => $link['label'], 'url' => $link['url'], 'routes' => []])->all(),
                ];
            }

            $menu[] = ['label' => 'Gallery', 'url' => $this->url('gallery.index'), 'routes' => ['gallery.*']];
            $menu[] = ['label' => 'Contact Us', 'url' => $this->url('contact.index'), 'routes' => ['contact.*']];
            $menu[] = ['label' => 'Donation', 'url' => $this->url('donation.index'), 'routes' => ['donation.*'], 'cta' => true];

            return $menu;
        });
    }

    /**
     * Enabled knowledge pages that are flagged for the menu: label and relative URL.
     *
     * @return Collection<int, array{label: string, url: string}>
     */
    public function knowledgeLinks(): Collection
    {
        return collect(Cache::rememberForever(self::KEY_KNOWLEDGE, fn () => $this->pagesWhere('show_in_menu')));
    }

    /**
     * Static quick links plus knowledge pages flagged for quick links.
     *
     * @return list<array{label: string, url: string, routes: list<string>}>
     */
    public function quickLinks(): array
    {
        return Cache::rememberForever(self::KEY_QUICK, function () {
            $links = [
                ['label' => 'Members', 'url' => $this->url('member.directory'), 'routes' => ['member.directory']],
                ['label' => 'Donation', 'url' => $this->url('donation.index'), 'routes' => ['donation.*']],
                ['label' => 'Gallery', 'url' => $this->url('gallery.index'), 'routes' => ['gallery.*']],
                ['label' => 'Contact Us', 'url' => $this->url('contact.index'), 'routes' => ['contact.*']],
            ];

            foreach ($this->pagesWhere('show_in_quick_links') as $page) {
                $links[] = ['label' => $page['label'], 'url' => $page['url'], 'routes' => []];
            }

            return $links;
        });
    }

    /**
     * Enabled committees by sort order, when the Management module is installed.
     *
     * @return Collection<int, array{name: string, slug: string, url: string}>
     */
    public function committees(): Collection
    {
        return collect(Cache::rememberForever(self::KEY_COMMITTEES, function () {
            try {
                if (! ModuleCheck::enabled('Management') || ! Schema::hasTable('committee')) {
                    return [];
                }

                return DB::table('committee')
                    ->whereNull('deleted_at')
                    ->where('status', config('core.enabled'))
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(['name', 'slug'])
                    ->map(fn ($row) => [
                        'name' => $row->name,
                        'slug' => $row->slug,
                        'url' => $this->url('management.committee', ['slug' => $row->slug]),
                    ])
                    ->all();
            } catch (Throwable) {
                return [];
            }
        }));
    }

    /**
     * Enabled knowledge pages flagged by $flagColumn. Returns an empty list until Pages has the
     * knowledge columns (page_type, show_in_menu, ...), so Website works before that migration.
     *
     * @return list<array{label: string, url: string}>
     */
    protected function pagesWhere(string $flagColumn): array
    {
        try {
            if (! Schema::hasColumn('pages', 'page_type') || ! Schema::hasColumn('pages', $flagColumn)) {
                return [];
            }

            $locale = app()->getLocale();

            return DB::table('pages')
                ->leftJoin('pages_translation as t', function ($join) use ($locale) {
                    $join->on('t.page_id', '=', 'pages.id')->where('t.locale', $locale);
                })
                ->whereNull('pages.deleted_at')
                ->where('pages.status', config('core.enabled'))
                ->where('pages.page_type', 2)
                ->where('pages.'.$flagColumn, config('core.yes'))
                ->orderBy('pages.sort_order')
                ->orderBy('pages.id')
                ->get(['pages.slug', 't.title'])
                ->map(fn ($row) => [
                    'label' => $row->title ?: $row->slug,
                    'url' => Route::has('pages.knowledge') ? $this->url('pages.knowledge', ['slug' => $row->slug]) : '/'.$row->slug,
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * A relative URL for a named route, or '#' when the route is not registered yet.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function url(string $name, array $parameters = []): string
    {
        try {
            return Route::has($name) ? route($name, $parameters, false) : '#';
        } catch (Throwable) {
            return '#';
        }
    }
}
