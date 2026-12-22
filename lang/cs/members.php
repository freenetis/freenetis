<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'sequence_name' => 'Číselná řada',
        'sequence_number' => 'Pořadové číslo',
        'registration' => 'Přihláška',
        'type_name' => 'Typ',
        'operator' => 'Provozovatel',
        'name' => 'Jméno',
        'street' => 'Ulice',
        'street_number' => 'Č. p.',
        'town' => 'Město',
        'quarter' => 'Městská část',
        'balance' => 'Stav účtu',
        'redirect' => 'Přesměrování',
        'whitelisted' => 'Bílá listina',
        'entrance_date' => 'Datum vstupu',
        'leaving_date' => 'Datum vystoupení',
        'entrance_fee' => 'Vstupní příspěvek',
        'variable_symbol' => 'Variabilní symbol',
        'comment' => 'Komentář',
        'organization_identifier' => 'IČ',
        'vat_organization_identifier' => 'DIČ',
        'membership_interrupt' => 'Přerušení členství',
        'cloud' => 'Oblast',
        'login' => 'Přihl. jméno',
        'added_by_login' => 'Přidal (přihl. jméno)',
        'former_past_limit' => 'Bývalý člen déle, než je lhůta',
    ],
    'whitelist_states' => [
        'none' => 'Není',
        'permanent' => 'Trvale',
        'temporary' => 'Dočasně',
    ],
    'redirect' => [
        'interrupted_membership' => ['short' => 'PČ', 'text' => 'Přerušení členství'],
        'debtor' => ['short' => 'DŽ', 'text' => 'Dlužník'],
        'payment_notice' => ['short' => 'UP', 'text' => 'Upozornění na placení'],
        'unallowed_connecting_place' => ['short' => 'NPM', 'text' => 'Nepovolené přípojné místo'],
        'connection_test_expired' => ['short' => 'PV', 'text' => 'Testovací připojení vypršelo'],
        'former_member' => ['short' => 'BČ', 'text' => 'Bývalý člen'],
        'user' => ['short' => 'UZ', 'text' => 'Uživatelská zpráva'],
    ],
];
