<?php

declare(strict_types=1);

return [
    'members' => 'Members',
    'list' => 'List of all members',
    'id' => 'ID',
    'registration' => 'Reg',
    'type' => 'Type',
    'name' => 'Name',
    'street' => 'Street',
    'street_number' => 'Street number',
    'town' => 'Town',
    'quarter' => 'Quarter',
    'balance' => 'Balance',
    'redirection' => 'Redirection',
    'whitelist' => 'Whitelist',
    'sequence' => 'Sequence',
    'sequence_number' => 'Sequence number',
    'entrance_date' => 'Entrance date',
    'leaving_date' => 'Leaving date',
    'entrance_fee' => 'Entrance fee',
    'variable_symbol' => 'Variable symbol',
    'comment' => 'Comment',
    'organization_identifier' => 'Organization identifier',
    'vat_organization_identifier' => 'VAT organization identifier',
    'added_by_login' => 'Added by (username)',
    'membership_interrupt' => 'Membership interrupt',
    'cloud' => 'Cloud',
    'login' => 'Login name',
    'add_new' => 'Add new member',
    'export_contacts' => 'Export contacts',
    'export_csv' => 'Export to CSV',
    'notifications' => 'Notifications',
    'actions' => 'Actions',
    'show' => 'Show member',
    'show_transfers' => 'Show transfers',
    'delete_confirm' => 'Do you really want to delete this record?',

    'tickets' => [
        'refused' => 'This installation does not keep tickets.',
    ],

    'interrupts' => [
        'refused' => 'This installation does not keep membership interrupts.',
    ],

    'redirections' => [
        'refused' => 'This installation does not keep redirections.',
    ],

    'redirect' => [
        'interrupted_membership' => ['short' => 'IM', 'text' => 'Membership interrupt'],
        'debtor' => ['short' => 'DB', 'text' => 'Debtor'],
        'payment_notice' => ['short' => 'PN', 'text' => 'Payment notice'],
        'unallowed_connecting_place' => ['short' => 'UCP', 'text' => 'Unallowed connecting place'],
        'connection_test_expired' => ['short' => 'CE', 'text' => 'Connection test expired'],
        'former_member' => ['short' => 'FM', 'text' => 'Former member'],
        'user' => ['short' => 'UM', 'text' => 'User message'],
    ],

    'applicants' => [
        'list' => 'Registered applicants',
        'connected_from' => 'Connected from',
        'registration_time' => 'Registration time',
        'approve' => 'Approve application for membership',
        'approve_selected' => 'Approve selected applicants',
        'delete' => 'Delete member',
        'show' => 'Show',
        'how_to_approve' => 'Registered applicants can be approved using action button (placed in each line).',
        'how_to_refuse' => 'Delete applicants for refusing of their request.',
    ],
];
