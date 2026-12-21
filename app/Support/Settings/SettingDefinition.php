<?php

declare(strict_types=1);

namespace App\Support\Settings;

final readonly class SettingDefinition
{
    public function __construct(
        public string $key,
        public SettingType $type,
        public bool|int|string $default,
        public bool $secret,
        /** The same for every tenant; otherwise each tenant has its own. */
        public bool $installation = false,
    ) {}
}
