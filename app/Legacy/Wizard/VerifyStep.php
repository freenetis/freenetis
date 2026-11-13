<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Import\Protocol;
use App\Legacy\Verify\Measurement;
use App\Legacy\Verify\MeasurementsTable;
use App\Legacy\Verify\Verifier;
use Illuminate\Support\Facades\Config;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\table;

/**
 * Poslední krok průvodce: sedí převedená databáze na starou (F2b.5)?
 */
final readonly class VerifyStep
{
    public function __construct(private Verifier $verifier) {}

    public function run(bool $interactive): bool
    {
        $measurements = $this->measure($interactive);
        $off = array_values(array_filter($measurements, static fn (Measurement $measurement): bool => ! $measurement->matches()));

        if ($off === []) {
            table(MeasurementsTable::HEADERS, MeasurementsTable::rows($measurements));
            info('Převedená databáze sedí na starou: počty řádků, tytéž řádky i peníze na haléř.');

            return true;
        }

        table(MeasurementsTable::HEADERS, MeasurementsTable::rows($off));
        error(sprintf('Odchylek: %d. Převedená databáze neodpovídá staré.', count($off)));
        note('Data zůstávají nahraná. Odchylku je potřeba vysvětlit dřív, než se na novou verzi přepne — stará databáze je nedotčená.');

        return false;
    }

    /** @return list<Measurement> */
    private function measure(bool $interactive): array
    {
        $protocol = $this->protocol();

        if (! $interactive) {
            return $this->verifier->run($protocol);
        }

        $progress = progress('Kontroluji převedenou databázi', $this->verifier->steps());
        $progress->start();
        $measurements = $this->verifier->run($protocol, static function (string $subject) use ($progress): void {
            $progress->hint($subject)->advance();
        });
        $progress->finish();

        return $measurements;
    }

    /** @return array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}> */
    private function protocol(): array
    {
        return Protocol::load(Config::string('freenetis.legacy_protocol'));
    }
}
