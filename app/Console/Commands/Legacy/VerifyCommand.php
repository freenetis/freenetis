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
use Throwable;

/** Fails as soon as a count, a sum of ids or an amount differs: that is the sign the conversion must not go live. */
final class VerifyCommand extends Command
{
    protected $signature = 'freenetis:legacy:verify
        {--protocol= : protokol importu (výchozí podle freenetis.legacy_protocol)}
        {--json= : kam zapsat naměřené hodnoty}';

    protected $description = 'Porovná převedenou databázi se starou — počty, tytéž řádky a peníze na haléř.';

    public function handle(Verifier $verifier): int
    {
        try {
            $measurements = $verifier->run(Protocol::load($this->protocol()));
        } catch (RuntimeException $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $off = array_values(array_filter($measurements, static fn (Measurement $measurement): bool => ! $measurement->matches()));
        $this->table(MeasurementsTable::HEADERS, MeasurementsTable::rows($off === [] ? $measurements : $off));

        foreach (MeasurementsTable::skipped($measurements) as $line) {
            $this->line($line);
        }

        // Saved after the printout: the write may fail and the measurements took minutes to compute.
        $this->save($measurements);

        if ($off !== []) {
            $this->error(sprintf('Odchylek: %d. Převedená databáze neodpovídá staré.', count($off)));

            return self::FAILURE;
        }

        $this->info('Sedí: počty řádků, tytéž řádky i částky na haléř.');

        return self::SUCCESS;
    }

    /** A path given on the command line must be readable: a typo would otherwise look like a conversion that deleted nothing. */
    private function protocol(): string
    {
        $path = $this->option('protocol');

        if (! is_string($path)) {
            return Config::string('freenetis.legacy_protocol');
        }

        return is_file($path) ? $path : throw new RuntimeException("Protokol importu {$path} tu není.");
    }

    /** @param  list<Measurement>  $measurements */
    private function save(array $measurements): void
    {
        $path = $this->option('json');

        if (! is_string($path) || $path === '') {
            return;
        }

        $directory = dirname($path);

        try {
            if (! is_dir($directory)) {
                mkdir($directory, 0o750, true);
            }

            file_put_contents($path, json_encode(
                ['measurements' => array_map(static fn (Measurement $measurement): array => $measurement->toArray(), $measurements)],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            )."\n");
        } catch (Throwable $failure) {
            $this->error("Naměřené hodnoty se do {$path} nezapsaly: {$failure->getMessage()}.");
        }
    }
}
