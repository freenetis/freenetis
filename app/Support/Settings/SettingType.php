<?php

declare(strict_types=1);

namespace App\Support\Settings;

use InvalidArgumentException;

/**
 * Typy, které nastavení umí. Textový sloupec v databázi je společný, typ
 * rozhoduje o tom, jak se hodnota čte a co se do ní smí uložit.
 */
enum SettingType: string
{
    case Bool = 'bool';
    case Int = 'int';
    case String = 'string';

    /** Hodnota z databáze převedená na svůj typ. */
    public function fromStorage(string $value): bool|int|string
    {
        return match ($this) {
            self::Bool => $value === '1',
            self::Int => (int) $value,
            self::String => $value,
        };
    }

    /** Hodnota připravená k uložení; odmítne, co do typu nepatří. */
    public function toStorage(bool|int|string $value): string
    {
        return match ($this) {
            self::Bool => $this->requireBool($value) ? '1' : '0',
            self::Int => (string) $this->requireInt($value),
            self::String => (string) $value,
        };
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
