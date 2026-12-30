<?php

return [
    'name' => 'Donation',

    'donation' => [
        'name' => 'Donation',
        'lang_path' => 'donation::donation.labels',
    ],

    'donor_story' => [
        'name' => 'DonorStory',
        'lang_path' => 'donation::donor_story.labels',
    ],

    'status' => ['pending' => 1, 'verified' => 2, 'rejected' => 3, 'refunded' => 4],

    'payment_methods' => ['upi' => 1, 'bank' => 2],

    'story_sources' => ['website' => 1, 'manual' => 2],

    // How long the emailed thank-you and receipt links stay valid. Kept short to limit exposure
    // of the donor's details (name, amount, receipt) if a link is forwarded, cached or logged.
    'signed_url_days' => 7,

    // Payment screenshot kept for the admin: re-encoded as JPEG, which also drops EXIF data.
    'screenshot' => ['max_long_edge' => 2000, 'quality' => 85],

    // The donor's photo: the private copy as uploaded (resized) and the public 5:6 crops.
    'donor_photo' => ['private_max' => 1200, 'width' => 1000, 'height' => 1200, 'thumb_width' => 500, 'thumb_height' => 600, 'quality' => 82],

    'reference_prefix' => 'DN-',

    // Dates a donor types, the financial year and the dashboard periods follow Indian time.
    'timezone' => 'Asia/Kolkata',

    // A payment older than this is not accepted from the website form.
    'payment_date_max_age_days' => 90,

    // Values of the `donation` settings row until an admin changes them.
    'defaults' => [
        'min_amount' => 500,
        'max_amount' => 500000,
        'suggested_amounts' => '501,1001,2501,5001',
        'intro_text' => 'Your donation supports the work of the Trust.',
        'payment_instructions' => 'Scan the QR code or pay to the UPI ID, then fill in the form below.',
        'verification_note' => 'We verify every donation within 2 working days.',
        'show_upi_link' => 1,
        'show_bank_details' => 1,
        'receipt_prefix' => 'TRUST',
        'screenshot_max_kb' => 5120,
        'donor_wall_enabled' => 1,
        'donor_wall_heading' => 'Our donors',
        'donor_wall_count' => 8,
        'donor_photo_max_kb' => 3072,
        'donors_page_enabled' => 1,
    ],

    /*
     * The Trust's approved payment details, written in .env by the developer. The public page
     * shows the settings only while they match these. There is deliberately no admin switch.
     */
    'integrity' => [
        'pins' => [
            'upi_id' => env('DONATION_PIN_UPI_ID'),
            'upi_payee_name' => env('DONATION_PIN_UPI_PAYEE_NAME'),
            'bank_account_number' => env('DONATION_PIN_BANK_ACCOUNT_NUMBER'),
            'bank_ifsc' => env('DONATION_PIN_BANK_IFSC'),
            'bank_account_name' => env('DONATION_PIN_BANK_ACCOUNT_NAME'),
            'upi_qr' => env('DONATION_PIN_UPI_QR_SHA256'),
        ],
        'alert_emails' => env('DONATION_INTEGRITY_ALERT_EMAILS'),
        'fail_closed' => (bool) env('DONATION_INTEGRITY_FAIL_CLOSED', true),
        'repeat_hours' => 6,
        'retention_days' => 90,
    ],
];
