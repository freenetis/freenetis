<?php

declare(strict_types=1);

namespace App\Support\Settings;

/**
 * Co se o jednom klíči nastavení ví předem: jakého je typu, co platí,
 * dokud ho nikdo nenastavil, a jestli je to tajemství.
 */
final readonly class SettingDefinition
{
    public function __construct(
        public string $key,
        public SettingType $type,
        public bool|int|string $default,
        public bool $secret,
    ) {}
}
