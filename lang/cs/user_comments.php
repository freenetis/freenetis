<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'datetime' => 'Čas',
        'target' => 'Ke komu nebo čemu',
        'text' => 'Komentář',
    ],
    'targets' => [
        'account' => 'Finanční stav člena :name',
        'job' => 'Práce uživatele :name',
        'request' => 'Požadavek',
        'connection_request' => 'Žádost o připojení',
        'log_queue' => 'Chyba a log',
        'other' => '',
    ],
];
