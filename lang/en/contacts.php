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
        'verify' => 'Verified',
        'mail_redirection' => 'Forward the inner mail to this e-mail',
        'type' => 'Kind',
        'comment' => 'Note',
    ],
    'groups' => [
        'contact' => 'Contact',
    ],
    'actions' => [
        'delete' => 'Delete',
        'create' => 'Add contact',
        'verify' => 'Verify',
    ],
    'confirm' => [
        'verify' => 'Mark this e-mail as verified? No verification message is sent.',
        'delete' => 'Delete this contact? Whoever else has it keeps it.',
    ],
    'messages' => [
        'added' => 'The contact has been added.',
        'saved' => 'The contact has been saved.',
        'deleted' => 'The contact has been deleted.',
        'verified' => 'The e-mail is verified.',
        'last' => 'You cannot delete the last phone or e-mail of a user. Add another one first.',
    ],
    'validation' => [
        'taken' => 'Somebody else already has this contact.',
        'phone' => 'The number does not fit the prefix +:code (:country).',
        'phone_taken' => 'Someone else already has this phone number.',
        'email_taken' => 'Someone else already has this e-mail.',
    ],
];
