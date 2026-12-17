<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | `freenetis` is bcrypt that also verifies legacy passwords (unsalted
    | `sha1`) and marks them for rehash on first login, see
    | `App\Support\Hashing\LegacyAwareHasher`.
    |
    */

    'driver' => env('HASH_DRIVER', 'freenetis'),

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => null,
    ],

];
