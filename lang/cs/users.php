<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'full_name' => 'Celé jméno',
        'name' => 'Jméno',
        'middle_name' => 'Prostřední jméno',
        'surname' => 'Příjmení',
        'login' => 'Uživatelské jméno',
        'type' => 'Typ',
        'member_name' => 'Člen',
        'member_id' => 'ID člena',
        'birthday' => 'Datum narození',
        'email' => 'E-mail',
        'phone' => 'Telefon',
        'jabber' => 'Jabber',
        'icq' => 'ICQ',
        'pre_title' => 'Titul před jménem',
        'post_title' => 'Titul za jménem',
        'password' => 'Heslo',
        'generate_password' => 'Vygenerovat jednorázové heslo',
    ],
    'help' => [
        'login' => '5 až 20 znaků, malá písmena bez diakritiky a číslice, začíná písmenem.',
        'generate_password' => 'Heslo se ukáže jednou po uložení. Uživatel si ho při prvním přihlášení změní.',
    ],
    'validation' => [
        'weak_password' => 'Heslo je příliš slabé. Přidejte číslice, velká písmena nebo jiné znaky.',
        'username' => 'Uživatelské jméno smí mít jen malá písmena bez diakritiky a číslice a začíná písmenem.',
    ],
    'kinds' => [
        'main_user' => 'hlavní',
        'other' => 'další',
    ],
];
