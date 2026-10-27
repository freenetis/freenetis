<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\FileSync;
use Illuminate\Support\Facades\Config;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\table;
use function Laravel\Prompts\text;

/**
 * Krok průvodce před preflightem: přenos souborů (F2b.3). Preflight pak
 * z jeho výsledku ukáže, co na disku chybí nebo nesedí s databází.
 */
final readonly class FilesStep
{
    public function __construct(private FileSync $sync) {}

    public function run(): void
    {
        $records = $this->sync->records();

        if ($records === 0) {
            return;
        }

        $manifest = Config::string('freenetis.legacy_files_manifest');

        if (! confirm(
            label: 'Přenést soubory staré instalace?',
            hint: number_format($records, 0, ',', ' ').' záznamů. Opakovaný přenos dorovná jen změny; starý strom zůstane, jak je.',
        )) {
            return;
        }

        $source = text(
            label: 'Kde leží soubory staré instalace?',
            placeholder: '/var/www/freenetis/media/upload',
            default: FileManifest::load($manifest)->source() ?? '',
            required: true,
            validate: static fn (string $directory): ?string => is_dir($directory) ? null : 'Takový adresář není.',
        );

        $progress = progress('Přenáším soubory', $records);
        $progress->start();
        $summary = $this->sync->run($source, $manifest, $progress->advance(...));
        $progress->finish();

        table(['', ''], $summary->rows());
    }
}
