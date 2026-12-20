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
        'archive' => 'Chcete tento VLAN archivovat? Z výpisu zmizí, dokud ho neobnovíte. U portů zůstane přiřazený.',
        'restore' => 'Chcete tento VLAN obnovit? Vrátí se do výpisu i na porty, které ho nesly.',
        'delete' => 'Chcete tento VLAN smazat trvale? Zmizí ze všech portů, které ho nesou, a smazání nejde vrátit.',
    ],
    'messages' => [
        'saved' => 'VLAN byl úspěšně uložen.',
        'archived' => 'VLAN byl archivován.',
        'restored' => 'VLAN byl obnoven.',
        'deleted' => 'VLAN byl trvale smazán.',
        'tag_taken' => 'VLAN nejde obnovit: tag :tag mezitím dostal jiný VLAN.',
    ],
    'validation' => [
        'tag_802_1q' => [
            'unique' => 'Už existuje VLAN s tímto tagem.',
        ],
    ],
];
