<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'type_name' => 'Kind',
        'value' => 'Value',
        'phone_country_id' => 'Prefix',
        'phone' => 'Phone',
        'email' => 'E-mail',
        'comment' => 'Note',
    ],
    'validation' => [
        'phone' => 'The number does not fit the prefix +:code (:country).',
        'phone_taken' => 'Someone else already has this phone number.',
        'email_taken' => 'Someone else already has this e-mail.',
    ],
];
