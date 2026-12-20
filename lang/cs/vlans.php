<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'name' => 'Název',
        'tag_802_1q' => 'Tag 802.1Q',
        'comment' => 'Komentář',
        'devices_count' => 'Počet zařízení',
    ],
    'groups' => [
        'basic' => 'Základní údaje',
    ],
    'help' => [
        'tag_802_1q' => 'Číslo VLANu podle 802.1Q, od 1 do 4094.',
    ],
    'actions' => [
        'create' => 'Přidat VLAN',
    ],
    'confirm' => [
        'delete' => 'Chcete opravdu smazat tento VLAN? Zmizí ze všech portů, které ho nesou.',
    ],
    'messages' => [
        'saved' => 'VLAN byl úspěšně uložen.',
        'deleted' => 'VLAN byl smazán.',
    ],
    'validation' => [
        'tag_802_1q' => [
            'unique' => 'Už existuje VLAN s tímto tagem.',
        ],
    ],
];
