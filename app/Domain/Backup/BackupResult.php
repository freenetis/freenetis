<?php

declare(strict_types=1);

namespace App\Domain\Backup;

/** Co po zálohování vzniklo a kam to odešlo. */
final readonly class BackupResult
{
    /** @param list<string> $destinations `disk:cesta` */
    public function __construct(
        public string $name,
        public int $bytes,
        public Manifest $manifest,
        public array $destinations,
        public ?string $localPath = null,
    ) {}
}
