<?php

declare(strict_types=1);

namespace App\Domain\Backup;

/** The defaults come from the settings; command-line switches override them for a single run. */
final readonly class BackupOptions
{
    /** @param list<string> $disks targets, disk names from `config/filesystems.php` */
    public function __construct(
        public array $disks,
        public string $path = 'freenetis-backup',
        public bool $includeFiles = false,
        public ?string $password = null,
        public int $keepArchives = 7,
        public int $keepDays = 30,
    ) {}

    public function withoutFiles(): self
    {
        return new self($this->disks, $this->path, false, $this->password, $this->keepArchives, $this->keepDays);
    }

    public function encryptedWith(?string $password): self
    {
        return new self($this->disks, $this->path, $this->includeFiles, $password, $this->keepArchives, $this->keepDays);
    }

    /** @param list<string> $disks */
    public function onDisks(array $disks): self
    {
        return new self($disks, $this->path, $this->includeFiles, $this->password, $this->keepArchives, $this->keepDays);
    }
}
