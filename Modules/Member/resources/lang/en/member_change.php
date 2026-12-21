<?php

return [
    'titles' => [
        'module' => 'Approval Queue',
        'head' => 'Approval Queue',
        'review' => 'Review request',
    ],

    'permissions' => [
        'list' => 'List',
        'filters' => 'Filter',
        'review' => 'Review',
        'approve' => 'Approve or reject',
    ],

    'labels' => [
        'id' => 'ID',
        'name' => 'Member',
        'email' => 'Email',
        'type' => 'Type',
        'changed_fields' => 'Changed',
        'email_verified' => 'Email verified',
        'submitted_at' => 'Submitted',
        'status' => 'Status',
        'reviewed_by' => 'Reviewed by',
        'reviewed_at' => 'Reviewed',
        'submitted_from' => 'Submitted from',
        'submitted_to' => 'Submitted to',
        'field' => 'Field',
        'current' => 'Current',
        'proposed' => 'Proposed',
        'ip' => 'IP address',
        'reason' => 'Reason (sent to the member)',
        'note' => 'Reason',
    ],

    'types' => [1 => 'Registration', 2 => 'Profile update'],

    'statuses' => [1 => 'Pending', 2 => 'Approved', 3 => 'Rejected', 4 => 'Superseded'],

    'actions' => ['create' => 'New', 'update' => 'Changed', 'delete' => 'Removed'],

    'buttons' => [
        'approve' => 'Approve',
        'reject' => 'Reject',
        'confirm_reject' => 'Reject request',
        'review' => 'Review',
        'back' => 'Back to queue',
        'member' => 'Open member',
    ],

    'review' => [
        'submitted_details' => 'Submitted details',
        'changes' => 'Changes',
        'photo' => 'Photo',
        'family' => 'Family changes',
        'account' => 'Account',
        'unverified' => 'The email address is not verified yet.',
        'override' => 'I have confirmed this person by phone (recorded)',
        'confirm_override' => 'Approve this account although its email address is not verified? This is recorded against your name.',
    ],

    'mail_type' => 'member profile',

    'messages' => [
        'approved' => 'Request approved.',
        'rejected' => 'Request rejected.',
        'not_pending' => 'This request has already been dealt with.',
        'member_deleted' => 'This member has been deleted.',
        'email_unverified' => 'The email address is not verified. Resend the verification email, or confirm the member by phone.',
        'no_records' => 'Nothing is waiting.',
    ],
];
