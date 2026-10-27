<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * Jak vážný je nález (5.8).
 *
 * Blokující zastaví převod, dokud o něm nerozhodne `resolutions`. Varování
 * převod nezastaví, ale má ho někdo přečíst. Informace popisuje
 * deterministický převod, který proběhne sám a zapíše se do protokolu.
 */
enum Severity: string
{
    case Blocker = 'blocker';
    case Warning = 'warning';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Blocker => 'BLOKUJE',
            self::Warning => 'varování',
            self::Info => 'informace',
        };
    }
}
