<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'type_name' => 'Druh',
        'value' => 'Hodnota',
        'comment' => 'Poznámka',
        'phone_country_id' => 'Předvolba',
        'phone' => 'Telefon',
        'email' => 'E-mail',
    ],
    'validation' => [
        'phone' => 'Číslo neodpovídá předvolbě +:code (:country).',
        'phone_taken' => 'Toto telefonní číslo už má někdo jiný.',
        'email_taken' => 'Tento e-mail už má někdo jiný.',
    ],
];
