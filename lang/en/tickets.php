<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'state' => 'State',
        'type_name' => 'Kind',
        'title' => 'Subject',
        'comment' => 'Description',
        'create_date' => 'Created',
        'priority' => 'Priority',
    ],
    'states' => [
        'new' => 'New',
        'planned' => 'Planned',
        'in_progress' => 'In progress',
        'done' => 'Done',
        'for_invoicing' => 'For invoicing',
        'agreed' => 'Agreed',
        'make_contract' => 'Make contract',
        'waiting' => 'Waiting',
    ],
    'priorities' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
    ],
];
