<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | Ovladač `freenetis` je bcrypt, který navíc ověří hesla zahašovaná starou
    | verzí (`sha1` bez soli) a označí je k přehašování, takže se přepíšou při
    | prvním přihlášení — viz `App\Support\Hashing\LegacyAwareHasher`.
    |
    */

    'driver' => env('HASH_DRIVER', 'freenetis'),

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => null,
    ],

];
