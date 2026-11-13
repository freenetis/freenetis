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

    /**
     * Hodnota z databáze převedená na svůj typ; co do typu nepatří, ohlásí.
     *
     * Přetypování by z `'yes'` udělalo vypnuto a z `'1 500'` nulu, a nikdo
     * by se nic nedozvěděl — přitom hodnoty do tabulky přinese převod staré
     * instalace, kde `config` typy nehlídá. Hlášení nenese hodnotu: klíč
     * může být tajemství.
     */
    public function fromStorage(string $value): bool|int|string
    {
        return match ($this) {
            self::Bool => $this->storedBool($value),
            self::Int => $this->storedInt($value),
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
