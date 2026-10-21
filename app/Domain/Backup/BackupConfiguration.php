<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use App\Support\Settings\Settings;

/**
 * Nastavení zálohy přečtené do jednoho objektu.
 *
 * Cíl, rozvrh, zádrž i heslo jsou **nastavení aplikace, ne konstanty**
 * (rozhodnuto 2026-10-20, kapitola 5.15) — mění je správce za běhu a heslo
 * leží v databázi zašifrované.
 */
final readonly class BackupConfiguration
{
    public function __construct(private Settings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->bool('backup_enabled');
    }

    public function schedule(): string
    {
        return $this->settings->string('backup_schedule');
    }

    public function options(): BackupOptions
    {
        $password = $this->settings->string('backup_password');

        return new BackupOptions(
            disks: $this->disks(),
            path: trim($this->settings->string('backup_path'), '/'),
            includeFiles: $this->settings->bool('backup_include_files'),
            password: $this->settings->bool('backup_encrypt') && $password !== '' ? $password : null,
            keepArchives: $this->settings->int('backup_keep_archives'),
            keepDays: $this->settings->int('backup_keep_days'),
        );
    }

    /** @return list<string> */
    private function disks(): array
    {
        $named = array_map(trim(...), explode(',', $this->settings->string('backup_disks')));

        return array_values(array_filter($named, static fn (string $disk): bool => $disk !== ''));
    }
}
