<?php

return [
    'name' => 'Management',
    'lang_path' => 'management::frontend',

    /*
     * One block per admin entity. `name` is the entity name used by the grid filter session
     * and the repository cache (`flushCacheFor`), `lang_path` the labels the grid reads its
     * column headings from.
     */
    'past_chairman' => [
        'name' => 'PastChairman',
        'lang_path' => 'management::past_chairman.labels',
    ],
    'trustee' => [
        'name' => 'Trustee',
        'lang_path' => 'management::trustee.labels',
    ],
    'committee' => [
        'name' => 'Committee',
        'lang_path' => 'management::committee.labels',
    ],
    'committee_member' => [
        'name' => 'CommitteeMember',
        'lang_path' => 'management::committee_member.labels',
    ],

    /** Photos are scaled to fit `max`, with a square cropped thumbnail. */
    'photo' => ['max' => 600, 'thumb' => 300, 'max_kb' => 2048],
];
