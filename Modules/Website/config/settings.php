<?php

/*
 * Settings tabs for the public site. `textarea` and `image` types come from the Settings module.
 * Labels live in resources/lang/en/settings.php.
 */
return [
    'website::settings.groups.branding' => [
        'site_name' => [
            'label' => 'website::settings.fields.site_name.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Parivar Trust',
        ],
        'tagline' => [
            'label' => 'website::settings.fields.tagline.label',
            'type' => 'text',
            'storage' => 'db',
        ],
        'logo' => [
            'label' => 'website::settings.fields.logo.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp,svg,ico',
            'help' => 'website::settings.fields.logo.comment',
        ],
        'favicon' => [
            'label' => 'website::settings.fields.favicon.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp,svg,ico',
            'help' => 'website::settings.fields.favicon.comment',
        ],
        'default_share_image' => [
            'label' => 'website::settings.fields.default_share_image.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp,svg,ico',
            'help' => 'website::settings.fields.default_share_image.comment',
        ],
        'default_meta_description' => [
            'label' => 'website::settings.fields.default_meta_description.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.default_meta_description.comment',
        ],
    ],
    'website::settings.groups.header' => [
        'header_email' => [
            'label' => 'website::settings.fields.header_email.label',
            'type' => 'text',
            'storage' => 'db',
        ],
        'header_phones' => [
            'label' => 'website::settings.fields.header_phones.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.header_phones.comment',
        ],
    ],
    'website::settings.groups.deity' => [
        'deity_left_image' => [
            'label' => 'website::settings.fields.deity_left_image.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp,svg,ico',
        ],
        'deity_left_label' => [
            'label' => 'website::settings.fields.deity_left_label.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Kuldevi Mataji',
        ],
        'deity_right_image' => [
            'label' => 'website::settings.fields.deity_right_image.label',
            'type' => 'image',
            'storage' => 'db',
            'mimes' => 'jpg,jpeg,png,webp,svg,ico',
        ],
        'deity_right_label' => [
            'label' => 'website::settings.fields.deity_right_label.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Dada',
        ],
    ],
    'website::settings.groups.footer' => [
        'footer_follow_text' => [
            'label' => 'website::settings.fields.footer_follow_text.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Follow the Trust for news, events and photos.',
        ],
        'office_address' => [
            'label' => 'website::settings.fields.office_address.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.office_address.comment',
        ],
        'office_email' => [
            'label' => 'website::settings.fields.office_email.label',
            'type' => 'text',
            'storage' => 'db',
        ],
        'copyright_text' => [
            'label' => 'website::settings.fields.copyright_text.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.copyright_text.comment',
            'default' => '© {year} {site_name}. All rights reserved.',
        ],
        'developer_credit' => [
            'label' => 'website::settings.fields.developer_credit.label',
            'type' => 'text',
            'storage' => 'db',
        ],
        'developer_credit_url' => [
            'label' => 'website::settings.fields.developer_credit_url.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.developer_credit_url.comment',
        ],
    ],
    'website::settings.groups.social' => [
        'facebook_url' => [
            'label' => 'website::settings.fields.facebook_url.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.facebook_url.comment',
        ],
        'x_url' => [
            'label' => 'website::settings.fields.x_url.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.x_url.comment',
        ],
        'youtube_url' => [
            'label' => 'website::settings.fields.youtube_url.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.youtube_url.comment',
        ],
    ],
    'website::settings.groups.contact' => [
        'temple_name' => [
            'label' => 'website::settings.fields.temple_name.label',
            'type' => 'text',
            'storage' => 'db',
        ],
        'temple_address' => [
            'label' => 'website::settings.fields.temple_address.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.temple_address.comment',
        ],
        'contact_phones' => [
            'label' => 'website::settings.fields.contact_phones.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.contact_phones.comment',
        ],
        'contact_emails' => [
            'label' => 'website::settings.fields.contact_emails.label',
            'type' => 'textarea',
            'storage' => 'db',
            'comment' => 'website::settings.fields.contact_emails.comment',
        ],
        'map_embed_url' => [
            'label' => 'website::settings.fields.map_embed_url.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.map_embed_url.comment',
        ],
        'travel_by_bus' => [
            'label' => 'website::settings.fields.travel_by_bus.label',
            'type' => 'textarea',
            'storage' => 'db',
        ],
        'travel_by_train' => [
            'label' => 'website::settings.fields.travel_by_train.label',
            'type' => 'textarea',
            'storage' => 'db',
        ],
        'travel_by_flight' => [
            'label' => 'website::settings.fields.travel_by_flight.label',
            'type' => 'textarea',
            'storage' => 'db',
        ],
        'distance_heading' => [
            'label' => 'website::settings.fields.distance_heading.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Distance from Amran',
        ],
    ],
    'website::settings.groups.home' => [
        'important_dates_subtitle' => [
            'label' => 'website::settings.fields.important_dates_subtitle.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Celebrations held at Amran',
        ],
        'home_bulletins_count' => [
            'label' => 'website::settings.fields.home_bulletins_count.label',
            'type' => 'number',
            'storage' => 'db',
            'default' => 5,
            'min' => 0,
        ],
        'home_ads_heading' => [
            'label' => 'website::settings.fields.home_ads_heading.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.home_ads_heading.comment',
            'default' => 'Advertisements',
        ],
        'home_ads_count' => [
            'label' => 'website::settings.fields.home_ads_count.label',
            'type' => 'number',
            'storage' => 'db',
            'default' => 6,
            'min' => 0,
        ],
        'home_student_corner_heading' => [
            'label' => 'website::settings.fields.home_student_corner_heading.label',
            'type' => 'text',
            'storage' => 'db',
            'default' => 'Student Corner',
        ],
        'home_student_corner_count' => [
            'label' => 'website::settings.fields.home_student_corner_count.label',
            'type' => 'number',
            'storage' => 'db',
            'default' => 8,
            'min' => 0,
        ],
        'home_section_order' => [
            'label' => 'website::settings.fields.home_section_order.label',
            'type' => 'text',
            'storage' => 'db',
            'comment' => 'website::settings.fields.home_section_order.comment',
            'default' => 'hero,important_dates,student_corner,donors,advertisements,bulletins_suggestion',
        ],
    ],
    'website::settings.groups.uploads' => [
        'pdf_max_kb' => [
            'label' => 'website::settings.fields.pdf_max_kb.label',
            'type' => 'number',
            'storage' => 'db',
            'default' => 10240,
            'min' => 0,
        ],
    ],
    'website::settings.groups.visitors' => [
        'online_window_minutes' => [
            'label' => 'website::settings.fields.online_window_minutes.label',
            'type' => 'number',
            'storage' => 'db',
            'default' => 5,
            'min' => 0,
        ],
    ],
    'website::settings.groups.seo' => [
        'enable_sitemap' => [
            'label' => 'website::settings.fields.enable_sitemap.label',
            'type' => 'select',
            'storage' => 'db',
            'options' => [config('core.yes') => 'Yes', config('core.no') => 'No'],
            'comment' => 'website::settings.fields.enable_sitemap.comment',
            'default' => 2,
        ],
    ],
];
