<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\TargetColumn;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * `freenetis:legacy:verify` (F2b.5, 5.8) — sedí převedená databáze na tu
 * starou?
 *
 * Měří se nová databáze proti staré, ne proti protokolu importu: ten říká
 * jen to, kolik řádků se rozhodnutím správce zahodit mělo (`read` minus
 * `written`), a o tolik se čekaný počet sníží. Všechno ostatní musí sedět
 * samo — tabulka, která cestou přišla o řádky, nebo peníze, které se
 * nesečtou na haléř, se tím pozná i tehdy, když import tvrdí, že doběhl.
 *
 * Co se nedá porovnat, se neměří a řekne proč: po smazaných řádcích se
 * součet identifikátorů ani peněz nemá s čím srovnat.
 */
final readonly class Verifier
{
    private const string WITHOUT_PROTOCOL = 'protokol importu tu není, takže se rozhodnutá mazání neodečetla';

    private const string AFTER_DELETING = 'rozhodnutí smazalo řádky, nemá se to s čím porovnat';

    public function __construct(private SchemaMap $map) {}

    public function steps(): int
    {
        return count($this->map->convertedTables()) + 1;
    }

    /**
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     * @param  (Closure(string): mixed)|null  $after  po každé tabulce
     * @return list<Measurement>
     */
    public function run(array $protocol, ?Closure $after = null): array
    {
        $measurements = [];

        foreach ($this->map->convertedTables() as $table) {
            array_push($measurements, ...$this->table($table, $this->dropped($protocol, $table)));

            if ($after instanceof Closure) {
                $after($table);
            }
        }

        array_push($measurements, ...$this->money($protocol));

        if ($after instanceof Closure) {
            $after('peníze');
        }

        return $measurements;
    }

    /** @return list<Measurement> */
    private function table(string $table, ?int $dropped): array
    {
        [$rows, $ids] = $this->legacy("SELECT COUNT(*) AS n, {$this->sumOfIds($table)} AS s FROM `{$table}`");
        [$targetRows, $targetIds] = $this->target("SELECT COUNT(*) AS n, {$this->sumOfIds($table)} AS s FROM \"{$table}\"");

        $note = $dropped === null ? self::WITHOUT_PROTOCOL : null;
        $measurements = [new Measurement('rows', $table, $rows - (float) ($dropped ?? 0), $targetRows, $note)];

        // Součet identifikátorů řekne, že se přenesly tytéž řádky, ne jen
        // jejich počet. Po smazaných řádcích nemá proti čemu stát.
        if ($ids !== null && $targetIds !== null) {
            $measurements[] = ($dropped ?? 0) === 0
                ? new Measurement('ids', $table, $ids, $targetIds, $note)
                : new Measurement('ids', $table, null, $targetIds, self::AFTER_DELETING);
        }

        return $measurements;
    }

    /**
     * Peníze na haléř (N2). Stará verze drží částky v `double` a převod je
     * zaokrouhluje po řádcích, takže i stará strana se musí sčítat
     * zaokrouhlená — jinak by se porovnávalo něco jiného, než co převod
     * dělá.
     *
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     * @return list<Measurement>
     */
    private function money(array $protocol): array
    {
        if (array_diff(['accounts', 'transfers'], $this->map->convertedTables()) !== []) {
            return [];
        }

        $measurements = [];

        foreach (['transfers' => 'amount', 'accounts' => 'balance'] as $table => $column) {
            $rounded = "ROUND(COALESCE({$column}, 0), 2)";
            $dropped = $this->dropped($protocol, $table);

            // Stará verze drží částky v `double`, a sčítat statisíce
            // dvojkových přibližných čísel se po cestě rozejde o víc než
            // haléř — sčítá se proto jako desetinné číslo. V cíli je
            // `numeric` a sčítá se přesně samo.
            [$legacy] = $this->legacy("SELECT SUM(CAST({$rounded} AS DECIMAL(20,2))) AS n, NULL AS s FROM `{$table}`");
            [$target] = $this->target("SELECT SUM({$rounded}) AS n, NULL AS s FROM \"{$table}\"");

            $measurements[] = ($dropped ?? 0) === 0
                ? new Measurement('money', "{$table}.{$column}", $legacy, $target, $dropped === null ? self::WITHOUT_PROTOCOL : null)
                : new Measurement('money', "{$table}.{$column}", null, $target, self::AFTER_DELETING);
        }

        $measurements[] = $this->drift(isset($protocol['accounts.balance']));

        return $measurements;
    }

    /**
     * Zůstatek účtu je ve staré verzi cache přepočítávaná v PHP a mohl se
     * se součtem převodů rozejít (N2). Po převodu musí sedět buď stejně
     * jako dřív, nebo — když se správce rozhodl přepočítat — vůbec.
     */
    private function drift(bool $recalculated): Measurement
    {
        $sums = 'SELECT account, SUM(delta) AS total FROM ('
            .'SELECT destination_id AS account, ROUND(amount, 2) AS delta FROM transfers WHERE destination_id IS NOT NULL '
            .'UNION ALL SELECT origin_id, -ROUND(amount, 2) FROM transfers WHERE origin_id IS NOT NULL'
            .') moves GROUP BY account';
        $from = "accounts a LEFT JOIN ({$sums}) s ON s.account = a.id "
            .'WHERE ABS(ROUND(COALESCE(a.balance, 0), 2) - COALESCE(s.total, 0)) >= 0.005';

        [$legacy] = $this->legacy("SELECT COUNT(*) AS n, NULL AS s FROM {$from}");
        [$target] = $this->target("SELECT COUNT(*) AS n, NULL AS s FROM {$from}");

        return new Measurement(
            'money',
            'accounts.balance_drift',
            $recalculated ? 0.0 : $legacy,
            $target,
            $recalculated ? 'zůstatky se podle rozhodnutí přepočítaly, žádný se rozcházet nesmí' : null,
        );
    }

    /**
     * Kolik řádků tabulky import zahodil rozhodnutím; `null` = protokol tu není.
     *
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     */
    private function dropped(array $protocol, string $table): ?int
    {
        $step = $protocol[$table] ?? null;

        return $step === null ? null : $step['read'] - $step['written'];
    }

    private function sumOfIds(string $table): string
    {
        return $this->map->legacy->hasId($table) && $this->map->target->column($table, 'id') instanceof TargetColumn ? 'SUM(id)' : 'NULL';
    }

    /** @return array{float, ?float} */
    private function legacy(string $sql): array
    {
        return $this->read($this->map->legacy->connection()->selectOne($sql));
    }

    /** @return array{float, ?float} */
    private function target(string $sql): array
    {
        return $this->read(DB::selectOne($sql));
    }

    /** @return array{float, ?float} */
    private function read(mixed $row): array
    {
        $count = is_object($row) ? ($row->n ?? null) : null;
        $sum = is_object($row) ? ($row->s ?? null) : null;

        return [is_numeric($count) ? (float) $count : 0.0, is_numeric($sum) ? (float) $sum : null];
    }
}
