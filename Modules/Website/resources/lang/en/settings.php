<?php

return [
    'groups' => [
        'branding' => 'Branding',
        'header' => 'Header',
        'deity' => 'Deity banners',
        'footer' => 'Footer',
        'social' => 'Social links',
        'contact' => 'Contact page',
        'home' => 'Home page',
        'uploads' => 'Uploads',
        'visitors' => 'Visitors',
        'seo' => 'Search engines',
    ],
    'fields' => [
        'site_name' => [
            'label' => 'Site name',
        ],
        'tagline' => [
            'label' => 'Tagline',
        ],
        'logo' => [
            'label' => 'Logo',
            'comment' => 'Shown in the header, footer and admin login. PNG or SVG with a transparent background works best.',
        ],
        'favicon' => [
            'label' => 'Favicon',
            'comment' => 'Square PNG, 512×512.',
        ],
        'default_share_image' => [
            'label' => 'Default share image',
            'comment' => '1200×630. Used when a page has no image of its own.',
        ],
        'default_meta_description' => [
            'label' => 'Default meta description',
            'comment' => 'Search engines show this when a page has no description of its own.',
        ],
        'header_email' => [
            'label' => 'Header email',
        ],
        'header_phones' => [
            'label' => 'Header phone numbers',
            'comment' => 'One number per line. Every line shows in the top bar.',
        ],
        'deity_left_image' => [
            'label' => 'Left deity image',
        ],
        'deity_left_label' => [
            'label' => 'Left deity label',
        ],
        'deity_right_image' => [
            'label' => 'Right deity image',
        ],
        'deity_right_label' => [
            'label' => 'Right deity label',
        ],
        'footer_follow_text' => [
            'label' => 'Follow text',
        ],
        'office_address' => [
            'label' => 'Trust office address',
            'comment' => 'English or Gujarati.',
        ],
        'office_email' => [
            'label' => 'Trust office email',
        ],
        'copyright_text' => [
            'label' => 'Copyright text',
            'comment' => '{year} and {site_name} are replaced.',
        ],
        'developer_credit' => [
            'label' => 'Developer credit',
        ],
        'developer_credit_url' => [
            'label' => 'Developer credit link',
            'comment' => 'Optional.',
        ],
        'facebook_url' => [
            'label' => 'Facebook URL',
            'comment' => 'Left empty, the button is hidden.',
        ],
        'x_url' => [
            'label' => 'X (Twitter) URL',
            'comment' => 'Left empty, the button is hidden.',
        ],
        'youtube_url' => [
            'label' => 'YouTube URL',
            'comment' => 'Left empty, the button is hidden.',
        ],
        'temple_name' => [
            'label' => 'Temple name',
        ],
        'temple_address' => [
            'label' => 'Temple address',
            'comment' => 'English or Gujarati.',
        ],
        'contact_phones' => [
            'label' => 'Contact phone numbers',
            'comment' => 'One per line.',
        ],
        'contact_emails' => [
            'label' => 'Contact email addresses',
            'comment' => 'One per line.',
        ],
        'map_embed_url' => [
            'label' => 'Google Map embed URL',
            'comment' => 'The src of the "Embed a map" iframe from Google Maps. No API key needed.',
        ],
        'travel_by_bus' => [
            'label' => 'Travel by bus',
        ],
        'travel_by_train' => [
            'label' => 'Travel by train',
        ],
        'travel_by_flight' => [
            'label' => 'Travel by flight',
        ],
        'distance_heading' => [
            'label' => 'Distance table heading',
        ],
        'important_dates_subtitle' => [
            'label' => 'Important dates subtitle',
        ],
        'home_bulletins_count' => [
            'label' => 'Bulletins shown on home',
        ],
        'home_ads_heading' => [
            'label' => 'Advertisements heading',
            'comment' => 'Leave empty to hide the heading.',
        ],
        'home_ads_count' => [
            'label' => 'Advertisements shown on home',
        ],
        'home_student_corner_heading' => [
            'label' => 'Student Corner heading',
        ],
        'home_student_corner_count' => [
            'label' => 'Student Corner entries shown on home',
        ],
        'home_section_order' => [
            'label' => 'Home section order',
            'comment' => 'Comma separated. Unknown names are ignored and missing ones are added at the end.',
        ],
        'pdf_max_kb' => [
            'label' => 'Maximum PDF size (KB)',
        ],
        'online_window_minutes' => [
            'label' => 'Minutes a visitor counts as online',
        ],
        'enable_sitemap' => [
            'label' => 'Publish sitemap.xml',
            'comment' => 'Switch on only when the Trust agrees.',
        ],
    ],
];
