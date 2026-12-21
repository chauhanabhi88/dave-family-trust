<?php

/*
 * The "Donation" settings tab. Stored in the `donation` settings row. The UPI and bank values
 * are shown on the public page only while they match the approved values in .env.
 */
$field = fn (string $key, string $type, array $extra = []) => [
    'label' => "donation::settings.{$key}.label",
    'type' => $type,
    'storage' => 'db',
] + $extra;

$comment = fn (string $key) => ['comment' => "donation::settings.{$key}.comment"];
$image = fn (string $key) => ['mimes' => 'jpg,jpeg,png,webp', 'help' => "donation::settings.{$key}.comment"];

return [
    'donation::settings.groups.amount' => [
        'min_amount' => $field('min_amount', 'number', ['min' => 1]),
        'max_amount' => $field('max_amount', 'number', ['min' => 1]),
        'suggested_amounts' => $field('suggested_amounts', 'text', $comment('suggested_amounts')),
    ],
    'donation::settings.groups.page' => [
        'donation_image' => $field('donation_image', 'image', $image('donation_image')),
        'intro_text' => $field('intro_text', 'textarea'),
        'payment_instructions' => $field('payment_instructions', 'textarea'),
        'verification_note' => $field('verification_note', 'text'),
    ],
    'donation::settings.groups.upi' => [
        'upi_qr_image' => $field('upi_qr_image', 'image', $image('upi_qr_image')),
        'upi_id' => $field('upi_id', 'text', $comment('upi_id')),
        'upi_payee_name' => $field('upi_payee_name', 'text'),
        'show_upi_link' => $field('show_upi_link', 'select', ['options' => getStatusOption()]),
    ],
    'donation::settings.groups.bank' => [
        'bank_account_name' => $field('bank_account_name', 'text', $comment('bank_account_name')),
        'bank_account_number' => $field('bank_account_number', 'text'),
        'bank_ifsc' => $field('bank_ifsc', 'text'),
        'bank_name' => $field('bank_name', 'text'),
        'bank_branch' => $field('bank_branch', 'text'),
        'bank_account_type' => $field('bank_account_type', 'text'),
        'show_bank_details' => $field('show_bank_details', 'select', ['options' => getStatusOption()]),
    ],
    'donation::settings.groups.receipt' => [
        'receipt_prefix' => $field('receipt_prefix', 'text', $comment('receipt_prefix')),
        'trust_registration_no' => $field('trust_registration_no', 'text'),
        'trust_pan' => $field('trust_pan', 'text'),
        'receipt_footer_text' => $field('receipt_footer_text', 'textarea'),
        'receipt_signatory' => $field('receipt_signatory', 'text'),
    ],
    'donation::settings.groups.notifications' => [
        'admin_notify_email' => $field('admin_notify_email', 'text', $comment('admin_notify_email')),
    ],
    'donation::settings.groups.uploads' => [
        'screenshot_max_kb' => $field('screenshot_max_kb', 'number', ['min' => 100] + $comment('screenshot_max_kb')),
    ],
    'donation::settings.groups.wall' => [
        'donor_wall_enabled' => $field('donor_wall_enabled', 'select', ['options' => getStatusOption()]),
        'donor_wall_heading' => $field('donor_wall_heading', 'text'),
        'donor_wall_count' => $field('donor_wall_count', 'number', ['min' => 1, 'max' => 60]),
        'donor_photo_max_kb' => $field('donor_photo_max_kb', 'number', ['min' => 100]),
        'donors_page_enabled' => $field('donors_page_enabled', 'select', ['options' => getStatusOption()]),
    ],
];
