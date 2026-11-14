<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Jazyky
    |--------------------------------------------------------------------------
    |
    | Jediný seznam povolených jazyků. Čte ho middleware `SetLocale`, který
    | jazyk požadavku vybírá podle `Accept-Language` (4.2), i `/version`, které
    | ho hlásí frontendu (5.3). Výchozí jazyk je `app.locale`.
    |
    */

    'locales' => ['cs', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Build
    |--------------------------------------------------------------------------
    |
    | Krátký hash commitu, ze kterého je image postavený. Předá ho CI při
    | stavbě; ve vývoji chybí. `/version` ho vrací, aby bylo vidět, který
    | build opravdu běží, a záloha ho zapíše k verzi aplikace.
    |
    */

    'build' => env('FREENETIS_BUILD'),

    /*
    |--------------------------------------------------------------------------
    | Časové pásmo, ve kterém instalace čte čas
    |--------------------------------------------------------------------------
    |
    | Ukládá se v UTC (`timestamptz`), ale uživatel čte hodiny, které vidí na
    | zdi. Stará verze měla pásmo natvrdo (`application/bootstrap.php:66`,
    | i s poznámkou „@todo FIXME: This is not clean solution“) a převod
    | z MySQL podle něj naivní `DATETIME` vykládá (N3), takže je to zároveň
    | pásmo, ve kterém byla stará data zapsaná. Nastavitelné je proto, že
    | jiná instalace může stát jinde.
    |
    */

    'display_timezone' => env('FREENETIS_DISPLAY_TIMEZONE', 'Europe/Prague'),

    /*
    |--------------------------------------------------------------------------
    | Převod staré instalace
    |--------------------------------------------------------------------------
    |
    | Soubor s rozhodnutími o blokujících nálezech převodu (5.8). Píše ho
    | průvodce `freenetis:migrate-from-legacy`, čte i preflight. Patří
    | instalaci, ne repozitáři — každá instance rozhoduje po svém.
    |
    */

    'legacy_resolutions' => env('FREENETIS_LEGACY_RESOLUTIONS', storage_path('app/legacy/resolutions.json')),

    // Protokol importu (F2b.2): co se přeneslo a co změnila která rozhodnutí
    // a převody. Jen počty, žádný obsah řádků.
    'legacy_protocol' => env('FREENETIS_LEGACY_PROTOCOL', storage_path('app/legacy/import-protocol.json')),

    // Manifest přenosu souborů (F2b.3): co leželo na disku staré instalace
    // a pod jakým klíčem je to v novém úložišti.
    'legacy_files_manifest' => env('FREENETIS_LEGACY_FILES_MANIFEST', storage_path('app/legacy/files.json')),

];
