<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'key' => 'Veřejný klíč',
    ],
    'groups' => [
        'key' => 'SSH klíč',
    ],
    'help' => [
        'key' => 'Jeden řádek ze souboru .pub, například ssh-ed25519 AAAA… jmeno@pocitac.',
    ],
    'actions' => [
        'delete' => 'Smazat',
        'create' => 'Přidat SSH klíč',
    ],
    'confirm' => [
        'delete' => 'Chcete SSH klíč smazat? Uživatel se jím už na zařízení nepřihlásí.',
    ],
    'messages' => [
        'added' => 'SSH klíč byl přidán.',
        'saved' => 'SSH klíč byl uložen.',
        'deleted' => 'SSH klíč byl smazán.',
    ],
    'validation' => [
        'private' => 'Tohle je soukromý klíč. Vložte veřejný, ze souboru s příponou .pub.',
    ],
];
