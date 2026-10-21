<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;

/**
 * Zádrž archivů na cíli.
 *
 * Dvě pravidla naráz a obě musí platit, aby archiv zůstal: vejde se do
 * počtu **a** není starší, než kolik dní se drží. Nejmladší archiv se
 * nemaže nikdy — cíl bez jediné zálohy je horší než cíl, který přetekl.
 */
final readonly class Retention
{
    public function prune(Filesystem $disk, BackupOptions $options): void
    {
        $archives = $this->archives($disk, $options->path);

        if (count($archives) <= 1) {
            return;
        }

        $oldest = Carbon::now()->subDays(max(0, $options->keepDays))->getTimestamp();
        $kept = 0;

        foreach ($archives as $path => $modified) {
            $kept++;

            if ($kept === 1) {
                continue;
            }

            $tooMany = $options->keepArchives > 0 && $kept > $options->keepArchives;
            $tooOld = $options->keepDays > 0 && $modified < $oldest;

            if ($tooMany || $tooOld) {
                $disk->delete($path);
            }
        }
    }

    /** @return array<string, int> cesta → čas změny, od nejmladšího */
    private function archives(Filesystem $disk, string $path): array
    {
        $found = [];

        foreach ($disk->files($path) as $file) {
            if (str_ends_with($file, '.zip')) {
                $found[$file] = $disk->lastModified($file);
            }
        }

        arsort($found);

        return $found;
    }
}
