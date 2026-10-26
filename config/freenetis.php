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

];
