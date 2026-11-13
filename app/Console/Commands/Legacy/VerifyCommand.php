<?php

declare(strict_types=1);

namespace App\Console\Commands\Legacy;

use App\Legacy\Import\Protocol;
use App\Legacy\Verify\Measurement;
use App\Legacy\Verify\MeasurementsTable;
use App\Legacy\Verify\Verifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use RuntimeException;

/**
 * `php artisan freenetis:legacy:verify` (F2b.5, 5.8)
 *
 * Porovná převedenou databázi se starou: počty řádků, součty
 * identifikátorů (tytéž řádky, ne jen tolik řádků) a peníze na haléř.
 * Obě databáze jen čte. Skončí chybou, jakmile něco nesedí — podle toho
 * se pozná, že se převod nemá přepínat do provozu.
 */
final class VerifyCommand extends Command
{
    protected $signature = 'freenetis:legacy:verify
        {--protocol= : protokol importu (výchozí podle freenetis.legacy_protocol)}
        {--json= : kam zapsat naměřené hodnoty}';

    protected $description = 'Porovná převedenou databázi se starou — počty, tytéž řádky a peníze na haléř.';

    public function handle(Verifier $verifier): int
    {
        $path = $this->option('protocol');

        try {
            $protocol = Protocol::load(is_string($path) ? $path : Config::string('freenetis.legacy_protocol'));
            $measurements = $verifier->run($protocol);
        } catch (RuntimeException $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->save($measurements);

        $off = array_values(array_filter($measurements, static fn (Measurement $measurement): bool => ! $measurement->matches()));
        $this->table(MeasurementsTable::HEADERS, MeasurementsTable::rows($off === [] ? $measurements : $off));

        if ($off !== []) {
            $this->error(sprintf('Odchylek: %d. Převedená databáze neodpovídá staré.', count($off)));

            return self::FAILURE;
        }

        $this->info('Sedí: počty řádků, tytéž řádky i peníze na haléř.');

        return self::SUCCESS;
    }

    /** @param  list<Measurement>  $measurements */
    private function save(array $measurements): void
    {
        $path = $this->option('json');

        if (! is_string($path) || $path === '') {
            return;
        }

        file_put_contents($path, json_encode(
            ['measurements' => array_map(static fn (Measurement $measurement): array => $measurement->toArray(), $measurements)],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        )."\n");
    }
}
