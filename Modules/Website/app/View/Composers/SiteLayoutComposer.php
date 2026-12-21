<?php

namespace Modules\Website\View\Composers;

use Illuminate\Contracts\View\View;
use Modules\Website\Services\Favicons;
use Modules\Website\Services\SiteMenu;
use Modules\Website\Services\VisitorCounter;
use Modules\Website\Support\SiteSettings;
use Throwable;

/**
 * Feeds `$site` to `theme::layouts.frontend.app`: branding, header contacts, footer, social
 * links, the code-built menu and the visitors-online count. Theme's SiteLayoutData fills in
 * anything missing, so the layout also renders without this module.
 */
class SiteLayoutComposer
{
    public function __construct(private SiteMenu $menu, private VisitorCounter $visitors, private Favicons $favicons) {}

    public function compose(View $view): void
    {
        $name = (string) SiteSettings::get('site_name', config('app.name', 'Trust'));

        $supplied = [
            'name' => $name,
            'tagline' => (string) SiteSettings::get('tagline', ''),
            'email' => (string) SiteSettings::get('header_email', ''),
            'phones' => array_map(
                fn (string $line) => ['label' => $line, 'tel' => preg_replace('/[^0-9+]/', '', $line) ?? ''],
                SiteSettings::lines('header_phones')
            ),
            'follow_text' => (string) SiteSettings::get('footer_follow_text', 'Follow the Trust for news, events and photos.'),
            'social' => array_filter([
                'Facebook' => (string) SiteSettings::get('facebook_url', ''),
                'X (Twitter)' => (string) SiteSettings::get('x_url', ''),
                'YouTube' => (string) SiteSettings::get('youtube_url', ''),
            ]),
            'address' => (string) SiteSettings::get('office_address', ''),
            'office_email' => (string) SiteSettings::get('office_email', ''),
            'copyright' => str_replace(
                ['{year}', '{site_name}'],
                [(string) now()->year, $name],
                (string) SiteSettings::get('copyright_text', '© {year} {site_name}. All rights reserved.')
            ),
            'developer_credit' => (string) SiteSettings::get('developer_credit', ''),
            'developer_url' => (string) SiteSettings::get('developer_credit_url', ''),
            'favicons' => $this->favicons->links(),
        ];

        if ($logo = SiteSettings::imageUrl('logo')) {
            $supplied['logo'] = $logo;
        }

        try {
            $supplied['menu'] = $this->menu->main();
            $supplied['knowledge'] = $this->menu->knowledgeLinks()->all();
            $supplied['quick_links'] = $this->menu->quickLinks();
            $supplied['visitors'] = $this->visitors->online();
            $supplied['visitors_url'] = route('website.visitors_online');
        } catch (Throwable) {
            // Fall back to Theme's defaults rather than fail the page.
        }

        $existing = $view->getData()['site'] ?? [];
        $view->with('site', array_replace($supplied, is_array($existing) ? $existing : []));
    }
}
