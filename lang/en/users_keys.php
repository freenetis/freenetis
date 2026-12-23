<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'key' => 'Public key',
    ],
    'groups' => [
        'key' => 'SSH key',
    ],
    'help' => [
        'key' => 'One line of the .pub file, such as ssh-ed25519 AAAA… name@computer.',
    ],
    'actions' => [
        'delete' => 'Delete',
        'create' => 'Add SSH key',
    ],
    'confirm' => [
        'delete' => 'Delete this SSH key? The user will no longer sign in to devices with it.',
    ],
    'messages' => [
        'added' => 'The SSH key has been added.',
        'saved' => 'The SSH key has been saved.',
        'deleted' => 'The SSH key has been deleted.',
    ],
    'validation' => [
        'private' => 'This is a private key. Paste the public one, from the file ending in .pub.',
    ],
];
