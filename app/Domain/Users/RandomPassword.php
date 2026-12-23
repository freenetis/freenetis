<?php

declare(strict_types=1);

namespace App\Domain\Users;

/** Letters and digits nobody mistakes for one another when a password is read aloud or copied by hand. */
final class RandomPassword
{
    private const string CHARACTERS = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function make(int $length = 10): string
    {
        $password = '';

        for ($position = 0; $position < $length; $position++) {
            $password .= self::CHARACTERS[random_int(0, strlen(self::CHARACTERS) - 1)];
        }

        return $password;
    }
}
