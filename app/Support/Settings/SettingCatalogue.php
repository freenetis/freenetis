<?php

declare(strict_types=1);

namespace App\Support\Settings;

use InvalidArgumentException;

/**
 * Seznam klíčů, které aplikace zná.
 *
 * Generovaný ze staré verze (`docs/settings/`) ze tří zdrojů naráz, protože
 * žádný sám nestačí: formulář nastavení říká typ, kód výchozí hodnotu
 * a produkční tabulka, co se doopravdy používá.
 *
 * Klíč mimo katalog je chyba, ne prázdná hodnota — překlep v názvu by jinak
 * tiše vrátil `null` a vypnul kus systému.
 */
final class SettingCatalogue
{
    /** @var array<string, SettingDefinition>|null */
    private ?array $definitions = null;

    /** @return array<string, SettingDefinition> */
    public function all(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        /** @var array<string, array{type: string, default: bool|int|string, secret: bool}> $raw */
        $raw = require database_path('seeders/data/settings.php');

        $definitions = [];
        foreach ($raw as $key => $entry) {
            $definitions[$key] = new SettingDefinition(
                key: $key,
                type: SettingType::from($entry['type']),
                default: $entry['default'],
                secret: $entry['secret'],
            );
        }

        return $this->definitions = $definitions;
    }

    public function get(string $key): SettingDefinition
    {
        return $this->all()[$key]
            ?? throw new InvalidArgumentException("Nastavení `{$key}` katalog nezná.");
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }
}
