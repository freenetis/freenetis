<?php

declare(strict_types=1);

namespace App\Support\Settings;

use InvalidArgumentException;

/** A key outside the catalogue is an error, not an empty value: a typo would otherwise silently switch a part of the system off. */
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
        /** @var list<string> $installation */
        $installation = require database_path('seeders/data/settings-installation.php');
        $installation = array_flip($installation);

        $definitions = [];
        foreach ($raw as $key => $entry) {
            $definitions[$key] = new SettingDefinition(
                key: $key,
                type: SettingType::from($entry['type']),
                default: $entry['default'],
                secret: $entry['secret'],
                installation: isset($installation[$key]),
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
