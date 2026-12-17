<?php

declare(strict_types=1);

namespace App\Support\Settings;

use InvalidArgumentException;

/** The database column is text for every setting; the type decides how a value is read and what may be stored. */
enum SettingType: string
{
    case Bool = 'bool';
    case Int = 'int';
    case String = 'string';

    /**
     * Throws instead of casting: a cast would turn `'yes'` into off and `'1 500'` into zero without a word.
     * The message carries no value, the key may be a secret.
     */
    public function fromStorage(string $value): bool|int|string
    {
        return match ($this) {
            self::Bool => $this->storedBool($value),
            self::Int => $this->storedInt($value),
            self::String => $value,
        };
    }

    public function toStorage(bool|int|string $value): string
    {
        return match ($this) {
            self::Bool => $this->requireBool($value) ? '1' : '0',
            self::Int => (string) $this->requireInt($value),
            self::String => (string) $value,
        };
    }

    private function storedBool(string $value): bool
    {
        return match ($value) {
            '1' => true,
            '0' => false,
            default => throw new InvalidArgumentException('Nastavení typu `bool` nedrží v databázi `0` ani `1`.'),
        };
    }

    private function storedInt(string $value): int
    {
        if (preg_match('/^-?\d+$/', $value) !== 1) {
            throw new InvalidArgumentException('Nastavení typu `int` nedrží v databázi celé číslo.');
        }

        return (int) $value;
    }

    private function requireBool(bool|int|string $value): bool
    {
        if (! is_bool($value)) {
            throw new InvalidArgumentException('Nastavení typu `bool` čeká pravdivostní hodnotu.');
        }

        return $value;
    }

    private function requireInt(bool|int|string $value): int
    {
        if (! is_int($value)) {
            throw new InvalidArgumentException('Nastavení typu `int` čeká celé číslo.');
        }

        return $value;
    }
}
