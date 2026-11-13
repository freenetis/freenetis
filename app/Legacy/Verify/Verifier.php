<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\TargetColumn;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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
 * součet identifikátorů ani částek nemá s čím srovnat.
 *
 * **Na úplnost schématu se tu neptáme** — jestli má převedená databáze
 * tytéž tabulky jako čerstvá instalace, měří F2b.6. Tady se jen odmítne
 * cíl, kde není ani jedna tabulka staré verze, aby se „sedí" nedalo říct
 * o databázi, ve které nic není.
 */
final readonly class Verifier
{
    private const string WITHOUT_PROTOCOL = 'protokol importu tu není, takže se rozhodnutá mazání neodečetla';

    private const string AFTER_DELETING = 'rozhodnutí smazalo řádky, nemá se to s čím porovnat';

    /** Krok, kterým import přepočítal zůstatky podle rozhodnutí správce. */
    private const string RECALCULATED = 'money.balance_drift accounts.balance (recalculate)';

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
        $tables = $this->map->convertedTables();

        if ($tables === []) {
            throw new RuntimeException('Cíl nemá ani jednu tabulku staré verze. Zmigroval jsi ho (`php artisan migrate`) a míří připojení, kam má?');
        }

        $measurements = [];

        foreach ($tables as $table) {
            array_push($measurements, ...$this->table($table, $this->dropped($protocol, $table)));

            if ($after instanceof Closure) {
                $after($table);
            }
        }

        array_push($measurements, ...$this->drift($protocol));

        if ($after instanceof Closure) {
            $after('zůstatky');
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

        return [...$measurements, ...$this->sums($table, $dropped, $note)];
    }

    /**
     * Částky na haléř. Nejen peníze z účtů a převodů: cíl má dvaadvacet
     * sloupců `numeric`, které stará verze drží v `double` a import je
     * všechny zaokrouhluje stejně — a součet identifikátorů říká jen,
     * které řádky dorazily, ne co v nich je.
     *
     * Sčítá se jako desetinné číslo: sčítat statisíce dvojkových
     * přibližných čísel se po cestě rozejde o víc než haléř (na kopii
     * produkce dal `double` o převodech 295 356 900,69999564 místo
     * 295 356 900,70). `CAST` zaokrouhluje stejně jako PHP, kterým to
     * zaokrouhluje import — `ROUND` v MySQL ne, ten na půlce zaokrouhlí
     * k sudé číslici.
     *
     * @return list<Measurement>
     */
    private function sums(string $table, ?int $dropped, ?string $note): array
    {
        $columns = $this->decimals($table);

        if ($columns === []) {
            return [];
        }

        if (($dropped ?? 0) !== 0) {
            return array_map(
                fn (string $column): Measurement => new Measurement('money', "{$table}.{$column}", null, null, self::AFTER_DELETING),
                array_keys($columns),
            );
        }

        $legacy = $this->sum(array_map(static fn (int $scale, string $column): string => "SUM(CAST(COALESCE(`{$column}`, 0) AS DECIMAL(20,{$scale})))", $columns, array_keys($columns)), "`{$table}`", true);
        $target = $this->sum(array_map(static fn (string $column): string => "SUM(COALESCE(\"{$column}\", 0))", array_keys($columns)), "\"{$table}\"", false);
        $measurements = [];

        foreach (array_keys($columns) as $index => $column) {
            $measurements[] = new Measurement('money', "{$table}.{$column}", $legacy[$index], $target[$index], $note);
        }

        return $measurements;
    }

    /**
     * Zůstatek účtu je ve staré verzi cache přepočítávaná v PHP a mohl se
     * se součtem převodů rozejít (N2). Po převodu musí sedět buď stejně
     * jako dřív, nebo — když se správce rozhodl přepočítat — vůbec.
     *
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     * @return list<Measurement>
     */
    private function drift(array $protocol): array
    {
        if (array_diff(['accounts', 'transfers'], $this->map->convertedTables()) !== []) {
            return [];
        }

        $dropped = ($this->dropped($protocol, 'transfers') ?? 0) + ($this->dropped($protocol, 'accounts') ?? 0);

        // Smazané převody nebo účty posunou součet, se kterým se zůstatek
        // porovnává, takže se rozcházet mají — proti čemu to měřit, není.
        if ($dropped !== 0) {
            return [new Measurement('count', 'accounts.balance_drift', null, null, self::AFTER_DELETING)];
        }

        $recalculated = isset($protocol['accounts.balance']['changes'][self::RECALCULATED]);
        [$legacy] = $this->legacy('SELECT COUNT(*) AS n, NULL AS s FROM '.$this->drifting('CAST(amount AS DECIMAL(20,2))', 'CAST(COALESCE(a.balance, 0) AS DECIMAL(20,2))'));
        [$target] = $this->target('SELECT COUNT(*) AS n, NULL AS s FROM '.$this->drifting('ROUND(amount, 2)', 'ROUND(COALESCE(a.balance, 0), 2)'));

        return [new Measurement(
            'count',
            'accounts.balance_drift',
            $recalculated ? 0.0 : $legacy,
            $target,
            $recalculated ? 'zůstatky se podle rozhodnutí přepočítaly, žádný se rozcházet nesmí' : null,
        )];
    }

    /** Účty, jejichž zůstatek nesedí se součtem jejich převodů. */
    private function drifting(string $amount, string $balance): string
    {
        $sums = 'SELECT account, SUM(delta) AS total FROM ('
            ."SELECT destination_id AS account, {$amount} AS delta FROM transfers WHERE destination_id IS NOT NULL "
            ."UNION ALL SELECT origin_id, -{$amount} FROM transfers WHERE origin_id IS NOT NULL"
            .') moves GROUP BY account';

        return "accounts a LEFT JOIN ({$sums}) s ON s.account = a.id WHERE ABS({$balance} - COALESCE(s.total, 0)) >= 0.005";
    }

    /** @return array<string, int> sloupec s desetinnými místy => jejich počet */
    private function decimals(string $table): array
    {
        $columns = [];

        foreach ($this->map->columns($table) as $pair) {
            $scale = $pair->target->scale();

            if ($scale !== null) {
                $columns[$pair->name()] = $scale;
            }
        }

        return $columns;
    }

    /** Kolik řádků tabulky import zahodil rozhodnutím; `null` = protokol tu není.
     *
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     */
    private function dropped(array $protocol, string $table): ?int
    {
        $step = $protocol[$table] ?? null;

        return $step === null ? null : $step['read'] - $step['written'];
    }

    /** Identifikátor se sčítá, jen když je to číslo — jinak by dotaz spadl. */
    private function sumOfIds(string $table): string
    {
        $target = $this->map->target->column($table, 'id');

        return $this->map->legacy->hasId($table) && $target instanceof TargetColumn && in_array($target->typeName, ['int2', 'int4', 'int8'], true)
            ? 'SUM(id)'
            : 'NULL';
    }

    /**
     * @param  list<string>  $aggregates
     * @return list<float>
     */
    private function sum(array $aggregates, string $table, bool $legacy): array
    {
        $select = [];

        foreach ($aggregates as $index => $aggregate) {
            $select[] = "{$aggregate} AS c{$index}";
        }

        $sql = 'SELECT '.implode(', ', $select)." FROM {$table}";
        $row = $legacy ? $this->map->legacy->connection()->selectOne($sql) : DB::selectOne($sql);
        $values = [];

        foreach (array_keys($aggregates) as $index) {
            $value = is_object($row) ? ($row->{"c{$index}"} ?? null) : null;
            $values[] = is_numeric($value) ? (float) $value : 0.0;
        }

        return $values;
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
