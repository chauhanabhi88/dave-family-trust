<?php

return [
    'donation::donation.title' => [
        'admin.donation.index' => 'donation::donation.permissions.index',
        'admin.donation.all' => 'donation::donation.permissions.all',
        'admin.donation.filters' => 'donation::donation.permissions.filters',
        'admin.donation.view' => 'donation::donation.permissions.view',
        'admin.donation.verify' => 'donation::donation.permissions.verify',
        'admin.donation.export' => 'donation::donation.permissions.export',
        'admin.donation.resend_receipt' => 'donation::donation.permissions.resend_receipt',
        'admin.donation.refund' => 'donation::donation.permissions.refund',
        'admin.donation.integrity' => 'donation::donation.permissions.integrity',
    ],
    'donation::donor_story.title' => [
        'admin.donor_story.index' => 'donation::donor_story.permissions.index',
        'admin.donor_story.filters' => 'donation::donor_story.permissions.filters',
        'admin.donor_story.create' => 'donation::donor_story.permissions.create',
        'admin.donor_story.edit' => 'donation::donor_story.permissions.edit',
        'admin.donor_story.delete' => 'donation::donor_story.permissions.delete',
        'admin.donor_story.mass_delete' => 'donation::donor_story.permissions.mass_delete',
    ],
];
