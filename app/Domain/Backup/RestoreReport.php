<?php

declare(strict_types=1);

namespace App\Domain\Backup;

final readonly class RestoreReport
{
    /**
     * @param  list<string>  $missing  files the manifest lists and the archive lacks
     * @param  list<string>  $corrupted  files whose content differs from the manifest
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
