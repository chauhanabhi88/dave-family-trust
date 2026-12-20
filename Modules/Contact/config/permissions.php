<?php

return [
    'contact::contact.permissions.contacts' => [
        'admin.contact.index' => 'contact::contact.permissions.list',
        'admin.contact.filters' => 'contact::contact.permissions.filters',
        'admin.contact.create' => 'contact::contact.permissions.create',
        'admin.contact.export' => 'contact::contact.permissions.export',
        'admin.contact.edit' => 'contact::contact.permissions.edit',
        'admin.contact.delete' => 'contact::contact.permissions.delete',
        'admin.contact.mass_delete' => 'contact::contact.permissions.mass_delete',
        'admin.contact.view' => 'contact::contact.permissions.view',
        'admin.contact.mark_read' => 'contact::contact.permissions.mark_read',
    ],
    'contact::suggestion.permissions.suggestions' => [
        'admin.suggestion.index' => 'contact::suggestion.permissions.list',
        'admin.suggestion.filters' => 'contact::suggestion.permissions.filters',
        'admin.suggestion.view' => 'contact::suggestion.permissions.view',
        'admin.suggestion.delete' => 'contact::suggestion.permissions.delete',
        'admin.suggestion.mass_delete' => 'contact::suggestion.permissions.mass_delete',
        'admin.suggestion.export' => 'contact::suggestion.permissions.export',
        'admin.suggestion.mark_read' => 'contact::suggestion.permissions.mark_read',
    ],
];
