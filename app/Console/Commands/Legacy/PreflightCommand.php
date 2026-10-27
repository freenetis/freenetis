<?php

declare(strict_types=1);

namespace App\Console\Commands\Legacy;

use App\Legacy\Preflight\FindingsTable;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

/**
 * `php artisan freenetis:legacy:preflight` (F2b.1, 5.8)
 *
 * Co ze staré databáze v Postgresu neprojde. Jen čte, nic nemění — dá se
 * pustit kolikrát je potřeba, i nad ostrou instalací. Cílové schéma musí
 * být zmigrované: převod do něj jen nahrává, takže ho bere jako zadání.
 */
final class PreflightCommand extends Command
{
    protected $signature = 'freenetis:legacy:preflight
        {--resolutions= : soubor s rozhodnutími o blokujících nálezech (výchozí ten, který píše průvodce)}
        {--json= : kam uložit celý report}';

    protected $description = 'Zkontroluje starou databázi před převodem (jen čte).';

    public function handle(Preflight $preflight, SchemaMap $map): int
    {
        try {
            $report = $preflight->run($map, $this->resolutions());
        } catch (InvalidArgumentException $invalid) {
            $this->error($invalid->getMessage());

            return self::FAILURE;
        }

        $this->print($report);
        $this->save($report);

        return $report->canConvert() ? self::SUCCESS : self::FAILURE;
    }

    private function resolutions(): Resolutions
    {
        $path = $this->option('resolutions');

        if (! is_string($path)) {
            return Resolutions::load(Config::string('freenetis.legacy_resolutions'));
        }

        if (! is_file($path)) {
            throw new InvalidArgumentException("Soubor s rozhodnutími {$path} neexistuje.");
        }

        return Resolutions::fromFile($path);
    }

    private function print(Report $report): void
    {
        $this->table(FindingsTable::HEADERS, FindingsTable::rows($report->findings));

        $open = count($report->openBlockers());

        $open === 0
            ? $this->info('Převod může začít: žádný blokující nález bez rozhodnutí.')
            : $this->error("Blokujících nálezů bez rozhodnutí: {$open}. Převod se nespustí.");
    }

    private function save(Report $report): void
    {
        $path = $this->option('json');

        if (is_string($path)) {
            file_put_contents($path, json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->line('  → '.$path);
        }
    }
}
