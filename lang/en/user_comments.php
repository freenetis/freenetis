<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'datetime' => 'Time',
        'target' => 'To',
        'text' => 'Comment',
    ],
    'targets' => [
        'account' => 'Financial state of member :name',
        'job' => 'Work of user :name',
        'request' => 'Request',
        'connection_request' => 'Connection request',
        'log_queue' => 'Error or log',
        'other' => '',
    ],
];
