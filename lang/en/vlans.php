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
        'delete' => 'Do you really want to delete this VLAN? It disappears from every port carrying it.',
    ],
    'messages' => [
        'saved' => 'The VLAN has been saved.',
        'deleted' => 'The VLAN has been deleted.',
    ],
    'validation' => [
        'tag_802_1q' => [
            'unique' => 'A VLAN with this tag already exists.',
        ],
    ],
];
