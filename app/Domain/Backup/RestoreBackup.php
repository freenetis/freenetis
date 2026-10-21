<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use App\Support\StringKeys;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;

/**
 * Obnova ze zálohy (5.15).
 *
 * Je **destruktivní**, takže volající musí potvrdit, co přepíše.
 *
 * Archiv z jiné verze schématu se **odmítne**, stejně jako u převodu
 * (`check-upgrade-path`, 5.8): data nasazená do schématu, které je jinde,
 * neselžou hned — selžou tím, že něco chybí, a pozná se to pozdě.
 *
 * ⚠️ Past, kterou je vidět až tady: přístupové údaje v nastavení jsou
 * zašifrované `APP_KEY`, a ten v archivu záměrně není. Obnova na čisté
 * instalaci potřebuje **nejdřív `APP_KEY`, teprve pak archiv** — jinak
 * se nastavení obnoví, ale žádné tajemství se z něj nepřečte.
 */
final readonly class RestoreBackup
{
    public function __construct(
        private DatabaseDump $database,
        private SchemaVersion $schema,
        private Filesystems $filesystems,
        private Filesystem $disk,
        private DatabaseManager $connections,
    ) {}

    public function from(string $archivePath, string $workingDirectory, ?string $password = null): RestoreReport
    {
        $archive = Archive::open($archivePath, $password);
        $manifest = $this->manifestOf($archive);

        $this->refuseForeignSchema($manifest);

        $this->disk->ensureDirectoryExists($workingDirectory);
        $dump = $workingDirectory.'/'.Archive::DATABASE;
        $archive->extract(Archive::DATABASE, $dump);

        if (hash_file('sha256', $dump) !== $manifest->databaseSha256) {
            throw new UnreadableArchive('Výpis databáze v archivu neodpovídá kontrolnímu součtu.');
        }

        // Vlastní spojení musí pryč: `pg_restore --clean` ruší tabulky
        // a čeká na zámky, které drží každá otevřená relace — včetně té,
        // ze které obnova běží. Bez tohohle se příkaz zasekne sám na sobě.
        $this->connections->purge();
        $this->database->readFrom($dump);
        $this->connections->reconnect();

        $this->disk->delete($dump);

        $restored = $this->files($archive, $manifest);
        $archive->close();

        return new RestoreReport($manifest, $restored['count'], $restored['missing'], $restored['corrupted']);
    }

    /** Verze schématu v archivu proti té, co je v databázi teď. */
    public function wouldRefuse(Manifest $manifest): ?string
    {
        $current = $this->schema->last();

        return $manifest->schemaVersion === $current
            ? null
            : "Archiv je ze schématu `{$manifest->schemaVersion}`, databáze je na `{$current}`.";
    }

    public function manifestOf(Archive $archive): Manifest
    {
        $decoded = json_decode($archive->read(Manifest::NAME), true);

        if (! is_array($decoded)) {
            throw new UnreadableArchive('Manifest archivu se nedá přečíst.');
        }

        return Manifest::fromArray(StringKeys::of($decoded));
    }

    private function refuseForeignSchema(Manifest $manifest): void
    {
        $refusal = $this->wouldRefuse($manifest);

        if ($refusal !== null) {
            throw new UnreadableArchive($refusal);
        }
    }

    /**
     * Soubory se zapisují až po databázi a hned se ověřují.
     *
     * @return array{count: int, missing: list<string>, corrupted: list<string>}
     */
    private function files(Archive $archive, Manifest $manifest): array
    {
        $disk = $this->filesystems->disk('files');
        $missing = [];
        $corrupted = [];
        $count = 0;

        foreach ($manifest->files as $path => $described) {
            $target = $disk->path($path);
            $this->disk->ensureDirectoryExists(dirname($target));

            try {
                $archive->extract(Archive::FILES.$path, $target);
            } catch (UnreadableArchive) {
                $missing[] = $path;

                continue;
            }

            if (hash_file('sha256', $target) !== $described['sha256']) {
                $corrupted[] = $path;

                continue;
            }

            $count++;
        }

        return ['count' => $count, 'missing' => $missing, 'corrupted' => $corrupted];
    }
}
