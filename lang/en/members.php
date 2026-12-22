<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'sequence_name' => 'Sequence',
        'sequence_number' => 'Sequence number',
        'registration' => 'Registration',
        'type_name' => 'Type',
        'operator' => 'Operator',
        'name' => 'Name',
        'street' => 'Street',
        'street_number' => 'Street number',
        'town' => 'Town',
        'quarter' => 'Quarter',
        'balance' => 'Balance',
        'redirect' => 'Redirection',
        'whitelisted' => 'Whitelist',
        'entrance_date' => 'Entrance date',
        'leaving_date' => 'Leaving date',
        'entrance_fee' => 'Entrance fee',
        'variable_symbol' => 'Variable symbol',
        'comment' => 'Comment',
        'organization_identifier' => 'Organization identifier',
        'vat_organization_identifier' => 'VAT organization identifier',
        'membership_interrupt' => 'Membership interrupt',
        'cloud' => 'Cloud',
        'login' => 'Username',
        'added_by_login' => 'Added by (username)',
        'former_past_limit' => 'Former member past the limit',
    ],
    'whitelist_states' => [
        'none' => 'None',
        'permanent' => 'Permanent',
        'temporary' => 'Temporary',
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
];
