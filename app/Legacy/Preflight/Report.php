<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Resolutions;

/** Výsledek preflightu. */
final readonly class Report
{
    /** @param  list<Finding>  $findings */
    public function __construct(public array $findings) {}

    /** Týž report, jen podle (změněných) rozhodnutí. */
    public function resolvedBy(Resolutions $resolutions): self
    {
        return new self(array_map($resolutions->apply(...), $this->findings));
    }

    /** @return list<Finding> */
    public function blockers(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->severity === Severity::Blocker);
    }

    /** @return list<Finding> Varování a informace — převod nezastaví, ale má je někdo přečíst. */
    public function notices(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->severity !== Severity::Blocker);
    }

    /** @return list<Finding> */
    public function openBlockers(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->isOpenBlocker());
    }

    /** @return list<Finding> Blokující nálezy, o kterých rozhodnutí nepomůže — např. stará verze schématu. */
    public function unresolvable(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->isOpenBlocker() && Resolutions::actionsFor($finding->code) === []);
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

    /**
     * @param  callable(Finding): bool  $filter
     * @return list<Finding>
     */
    private function only(callable $filter): array
    {
        return array_values(array_filter($this->findings, $filter));
    }
}
