<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/** Výsledek preflightu. */
final readonly class Report
{
    /** @param  list<Finding>  $findings */
    public function __construct(public array $findings) {}

    /** @return list<Finding> */
    public function openBlockers(): array
    {
        return array_values(array_filter($this->findings, static fn (Finding $finding): bool => $finding->isOpenBlocker()));
    }

    public function canConvert(): bool
    {
        return $this->openBlockers() === [];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'can_convert' => $this->canConvert(),
            'findings' => array_map(static fn (Finding $finding): array => $finding->toArray(), $this->findings),
        ];
    }
}
