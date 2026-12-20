<?php

return [
    'name' => 'Mail',
    'cache' => [
        'name' => 'Mail',
        'mail_log' => 'MailLog'
    ],
    'mail_name' => 'mail',
    'enable_mail_log' => 1,
    'mail_log_status' => [
        'success' => 1,
        'failed' => 2,
    ],
    'lang_path' => 'mail::mail.labels',

    /*
     * ##keys## each template slug is sent with. Shown as help on the template edit page,
     * and checked against the seeded default bodies by the tests.
     */
    'template_placeholders' => [
        'customer-register-verify-email' => ['customer_name', 'link'],
        'admin-notification-customer-registartion' => ['customer_id', 'customer_name', 'customer_email', 'customer_contact', 'review_url'],
        'customer-reset-password' => ['email', 'token', 'reset_url'],
        'admin-reset-password' => ['email', 'token', 'reset_url'],
        'member-registration-received' => ['member_name'],
        'member-account-approved' => ['member_name', 'login_url', 'profile_url'],
        'member-account-rejected' => ['member_name', 'reason', 'contact_url'],
        'member-profile-submitted-admin' => ['member_name', 'type', 'changed_fields', 'review_url'],
        'member-profile-approved' => ['member_name', 'profile_url'],
        'member-profile-rejected' => ['member_name', 'reason', 'account_url'],
        'contact-us-inquiry' => ['name', 'email', 'phone', 'question'],
        'suggestion-received' => ['name', 'email', 'message'],
        'donation-submitted' => ['donor_name', 'amount', 'reference', 'upi_reference', 'payment_date', 'verification_note'],
        'donation-submitted-admin' => ['donor_name', 'amount', 'reference', 'upi_reference', 'payment_method', 'review_url'],
        'donation-receipt' => ['donor_name', 'amount', 'amount_words', 'receipt_no', 'date', 'payment_method', 'upi_reference', 'receipt_url'],
        'donation-rejected' => ['donor_name', 'amount', 'reference', 'reason', 'contact_url'],
    ],

    /* Available in every template without being passed. */
    'global_placeholders' => ['base_url', 'app_name', 'media'],
];
