<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'type_name' => 'Druh',
        'value' => 'Hodnota',
        'verify' => 'Ověřený',
        'mail_redirection' => 'Přeposílat na tento e-mail vnitřní poštu',
        'type' => 'Druh',
        'comment' => 'Poznámka',
        'phone_country_id' => 'Předvolba',
        'phone' => 'Telefon',
        'email' => 'E-mail',
    ],
    'groups' => [
        'contact' => 'Kontakt',
    ],
    'actions' => [
        'delete' => 'Smazat',
        'create' => 'Přidat kontakt',
        'verify' => 'Ověřit',
    ],
    'confirm' => [
        'verify' => 'Chcete e-mail označit za ověřený? Ověřovací zpráva se neodešle.',
        'delete' => 'Chcete kontakt smazat? Pokud ho má i někdo jiný, zůstane mu.',
    ],
    'messages' => [
        'added' => 'Kontakt byl přidán.',
        'saved' => 'Kontakt byl uložen.',
        'deleted' => 'Kontakt byl smazán.',
        'verified' => 'E-mail je ověřený.',
        'last' => 'Poslední telefon ani e-mail uživatele nemůžete smazat. Nejdřív přidejte jiný.',
    ],
    'validation' => [
        'taken' => 'Tento kontakt už má někdo jiný.',
        'phone' => 'Číslo neodpovídá předvolbě +:code (:country).',
        'phone_taken' => 'Toto telefonní číslo už má někdo jiný.',
        'email_taken' => 'Tento e-mail už má někdo jiný.',
    ],
];
