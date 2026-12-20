<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'name' => 'Name',
        'tag_802_1q' => '802.1Q tag',
        'comment' => 'Comment',
        'devices_count' => 'Number of devices',
    ],
    'groups' => [
        'basic' => 'Basic information',
    ],
    'help' => [
        'tag_802_1q' => 'The VLAN number by 802.1Q, from 1 to 4094.',
    ],
    'actions' => [
        'create' => 'Add VLAN',
    ],
    'confirm' => [
        'archive' => 'Archive this VLAN? It leaves the listing until you restore it. Its ports keep it.',
        'restore' => 'Restore this VLAN? It comes back to the listing and to the ports that carried it.',
        'delete' => 'Delete this VLAN permanently? It disappears from every port carrying it, and this cannot be undone.',
    ],
    'messages' => [
        'saved' => 'The VLAN has been saved.',
        'archived' => 'The VLAN has been archived.',
        'restored' => 'The VLAN has been restored.',
        'deleted' => 'The VLAN has been deleted permanently.',
        'tag_taken' => 'The VLAN cannot be restored: another VLAN has taken tag :tag meanwhile.',
    ],
    'validation' => [
        'tag_802_1q' => [
            'unique' => 'A VLAN with this tag already exists.',
        ],
    ],
];
