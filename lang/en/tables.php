<?php

declare(strict_types=1);

return [
    'actions' => [
        'create' => 'Add',
        'show' => 'Show',
        'edit' => 'Edit',
        'archive' => 'Archive',
        'tenant' => 'Tenant',
        'restore' => 'Restore',
        'delete' => 'Delete permanently',
    ],
    'confirm' => [
        'archive' => 'Archive this record? It leaves the listing until you restore it.',
        'restore' => 'Restore this record? It comes back to the listing.',
        'delete' => 'Delete this record permanently? This cannot be undone.',
    ],
    'fields' => [
        'archive' => 'Archive',
        'tenant' => 'Tenant',
    ],
    'archive' => [
        'active' => 'Active',
        'archived' => 'Archived',
    ],
];
