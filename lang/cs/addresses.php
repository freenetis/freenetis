<?php

declare(strict_types=1);

return [
    'fields' => [
        'point_name' => 'Jméno adresního bodu',
        'town_id' => 'Obec',
        'street_id' => 'Ulice',
        'street_number' => 'Číslo domu',
        'country_id' => 'Stát',
        'gps' => 'GPS',
        'allow_invalid' => 'Neúplná adresa',
        'town' => 'Název obce',
        'quarter' => 'Část obce',
        'zip_code' => 'PSČ',
        'street' => 'Název ulice',
    ],
    'groups' => [
        'town' => 'Údaje obce',
        'street' => 'Údaje ulice',
    ],
    'help' => [
        'point_name' => 'Například Vysílač Javorník. Podle jména bod příště najdete. Jméno je společné všem, kdo mají tento bod.',
        'street_id' => 'Obec bez ulic má místo ulice své jméno.',
        'street_number' => 'Například 367/5 nebo ev.č.12.',
        'gps' => 'Zeměpisná šířka a délka, například 49.0880, 17.8735.',
        'allow_invalid' => 'Adresa bez ulice nebo bez úplného čísla.',
        'quarter' => 'Nechte prázdné, pokud obec části nemá.',
    ],
    'lookup' => 'Najít adresu nebo pojmenovaný adresní bod',
    'sources' => [
        'ours' => 'V systému',
        'register' => 'Registr adres',
    ],
    'messages' => [
        'town_saved' => 'Obec byla přidána.',
        'street_saved' => 'Ulice byla přidána.',
    ],
    'validation' => [
        'town' => 'Vyberte obec z nabídky.',
        'street' => 'Vyberte ulici, která patří do zvolené obce.',
        'street_number' => 'Číslo domu není úplné. Zadejte ho jako 367, 367/5 nebo ev.č.12.',
        'gps' => 'Zadejte souřadnice jako 49.0880, 17.8735.',
        'town_exists' => 'Tato obec už v seznamu je.',
        'street_exists' => 'Tato ulice už v obci je.',
    ],
    'register_unavailable' => 'Registr adres teď neodpovídá. Nabízíme jen adresy ze systému.',
    'place_not_found' => 'Pro tuto adresu se poloha nenašla.',
    'map_unavailable' => 'Mapa teď neodpovídá. Souřadnice zadejte ručně, nebo je nechte prázdné.',
];
