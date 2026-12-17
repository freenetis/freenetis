<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'state' => 'Stav',
        'type_name' => 'Druh',
        'title' => 'Předmět',
        'comment' => 'Popis',
        'create_date' => 'Vytvořeno',
        'priority' => 'Priorita',
    ],
    'states' => [
        'new' => 'Nový',
        'planned' => 'Naplánovaný',
        'in_progress' => 'Probíhá',
        'done' => 'Hotovo',
        'for_invoicing' => 'K fakturaci',
        'agreed' => 'Dohodnutý',
        'make_contract' => 'Udělat smlouvu',
        'waiting' => 'Čeká',
    ],
    'priorities' => [
        'low' => 'Nízká',
        'medium' => 'Střední',
        'high' => 'Vysoká',
    ],
];
