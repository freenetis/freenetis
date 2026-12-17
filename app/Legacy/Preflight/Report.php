<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Resolutions;

final readonly class Report
{
    /** @param  list<Finding>  $findings */
    public function __construct(public array $findings) {}

    /** @return list<Finding> */
    public function blockers(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->severity === Severity::Blocker);
    }

    /** @return list<Finding> warnings and information: they do not stop the conversion, but somebody should read them */
    public function notices(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->severity !== Severity::Blocker);
    }

    /** @return list<Finding> */
    public function openBlockers(): array
    {
        return $this->only(static fn (Finding $finding): bool => $finding->isOpenBlocker());
    }

    /** @return list<Finding> blocking findings no decision resolves, e.g. an old schema version */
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
