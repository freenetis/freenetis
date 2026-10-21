<?php

declare(strict_types=1);

namespace App\Domain\Backup;

/** Co obnova udělala a co po ní nesedí. */
final readonly class RestoreReport
{
    /**
     * @param  list<string>  $missing  soubory, které archiv slíbil a nedodal
     * @param  list<string>  $corrupted  soubory, jejichž obsah neodpovídá manifestu
     */
    public function __construct(
        public Manifest $manifest,
        public int $restoredFiles,
        public array $missing = [],
        public array $corrupted = [],
    ) {}

    public function isClean(): bool
    {
        return $this->missing === [] && $this->corrupted === [];
    }
}
