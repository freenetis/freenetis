<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * A blocker stops the conversion until the admin decides on it. A warning
 * does not, but somebody should read it. Information describes
 * a deterministic conversion that happens by itself and is written to
 * the protocol.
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
