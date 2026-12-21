<?php

namespace Modules\Website\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Website\Services\SiteMenu;
use Modules\Website\Support\ModuleCheck;
use Modules\Website\Support\SiteSettings;

class SitemapController extends Controller
{
    /**
     * sitemap.xml: only when the Trust has switched it on in Settings, otherwise a 404.
     */
    public function index(SiteMenu $menu): Response
    {
        if ((int) SiteSettings::get('enable_sitemap', config('core.no')) !== (int) config('core.yes')) {
            abort(404);
        }

        $xml = Cache::remember('website.sitemap', 3600, function () use ($menu) {
            $paths = ['/'];

            foreach (['member.directory', 'gallery.index', 'contact.index', 'donation.index', 'website.student_corner', 'management.past_chairmen', 'management.trustees'] as $name) {
                if (Route::has($name)) {
                    $paths[] = route($name, [], false);
                }
            }

            foreach ($menu->knowledgeLinks() as $link) {
                $paths[] = $link['url'];
            }

            foreach ($menu->committees() as $committee) {
                $paths[] = $committee['url'];
            }

            if (ModuleCheck::enabled('Gallery') && Route::has('gallery.album')) {
                foreach (app(GalleryAlbumRepository::class)->forIndex() as $album) {
                    $paths[] = route('gallery.album', $album->slug, false);
                }
            }

            $body = collect(array_unique($paths))
                ->filter(fn ($path) => $path !== '#')
                ->map(fn ($path) => '  <url><loc>'.e(url($path)).'</loc></url>')
                ->implode("\n");

            return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n".$body."\n".'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    /**
     * robots.txt: open to crawlers in production (minus private areas), closed everywhere else.
     */
    public function robots(): Response
    {
        if (! app()->environment('production')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
        }

        $lines = [
            'User-agent: *',
            'Disallow: /'.trim((string) config('core.admin-prefix'), '/'),
            'Disallow: /my-account',
            'Disallow: /donation/thank-you',
            'Disallow: /donation/receipt',
            'Disallow: /offline',
        ];

        if ((int) SiteSettings::get('enable_sitemap', config('core.no')) === (int) config('core.yes')) {
            $lines[] = 'Sitemap: '.route('website.sitemap');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
