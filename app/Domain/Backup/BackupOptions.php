<?php

declare(strict_types=1);

namespace App\Domain\Backup;

/**
 * Co se do zálohy pustí.
 *
 * Výchozí hodnoty říká nastavení — příkaz bez rozvrhu a bez cíle není
 * záloha —, přepínače na příkazové řádce je přebijí pro jeden běh.
 */
final readonly class BackupOptions
{
    /** @param list<string> $disks cíle; jména disků z `config/filesystems.php` */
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
