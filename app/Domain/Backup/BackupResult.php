<?php

declare(strict_types=1);

namespace App\Domain\Backup;

final readonly class BackupResult
{
    /** @param list<string> $destinations `disk:path` */
    public function __construct(
        public string $name,
        public int $bytes,
        public Manifest $manifest,
        public array $destinations,
        public ?string $localPath = null,
    ) {}
}
