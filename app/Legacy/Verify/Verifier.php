<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\TargetColumn;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Checks that the converted database matches the legacy one.
 *
 * The new database is measured against the old one, not against the import
 * protocol: the protocol only says how many rows the admin's decisions
 * dropped (`read` minus `written`), which lowers the expected count.
 * Everything else must match by itself, so a table that lost rows or money
 * that is off by a haléř shows even when the import claims it finished.
 *
 * What cannot be compared is not measured and says why: after deleted
 * rows there is nothing to hold a sum of ids or amounts against.
 *
 * Schema completeness is not asked here; only a target without a single
 * legacy table is refused, so that "matches" cannot be said of an empty
 * database.
 */
final readonly class Verifier
{
    private const string WITHOUT_PROTOCOL = 'protokol importu tu není, takže se rozhodnutá mazání neodečetla';

    private const string AFTER_DELETING = 'rozhodnutí smazalo řádky, nemá se to s čím porovnat';

    /** The step in which the import recalculated balances on the admin's decision. */
    private const string RECALCULATED = 'money.balance_drift accounts.balance (recalculate)';

    public function __construct(private SchemaMap $map, private TenantMeasurements $tenants, private OperatorMeasurements $operators) {}

    public function steps(): int
    {
        return count($this->map->convertedTables()) + 1;
    }

    /**
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     * @param  (Closure(string): mixed)|null  $after  called after each table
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
        $measurements[] = $this->tenants->rowRules();
        array_push($measurements, ...$this->operators->all($tables));

        if ($after instanceof Closure) {
            $after('zůstatky');
        }

        return $measurements;
    }

    /** @return list<Measurement> */
    private function table(string $table, ?int $dropped): array
    {
        [$rows, $ids] = $this->legacy("SELECT COUNT(*) AS n, {$this->sumOfIds($table)} AS s FROM {$this->rowsOf($table)}");
        [$targetRows, $targetIds] = $this->target("SELECT COUNT(*) AS n, {$this->sumOfIds($table)} AS s FROM \"{$table}\"");

        $note = $dropped === null ? self::WITHOUT_PROTOCOL : null;
        $measurements = [new Measurement('rows', $table, $rows - (float) ($dropped ?? 0), $targetRows, $note)];

        // A sum of ids says the same rows arrived, not just as many; after
        // deleted rows there is nothing to hold it against.
        if ($ids !== null && $targetIds !== null) {
            $measurements[] = ($dropped ?? 0) === 0
                ? new Measurement('ids', $table, $ids, $targetIds, $note)
                : new Measurement('ids', $table, null, $targetIds, self::AFTER_DELETING);
        }

        return [...$measurements, ...$this->tenants->of($table, $targetRows), ...$this->sums($table, $dropped, $note)];
    }

    /**
     * Not only account and transfer money: the target has twenty-two
     * `numeric` columns that legacy keeps as `double` and the import rounds
     * all alike, and a sum of ids says only which rows arrived, not what is
     * in them.
     *
     * Summed as decimals: adding hundreds of thousands of binary floats
     * drifts by more than a haléř (on a production copy `double` gave
     * 295 356 900,69999564 for transfers instead of 295 356 900,70). `CAST`
     * rounds like PHP, which the import rounds with; MySQL `ROUND` does not,
     * it rounds a half to the even digit.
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

        $legacyNames = array_map(fn (string $column): string => $this->map->pair($table, $column)?->name() ?? $column, array_keys($columns));
        $legacy = $this->sum(array_map(static fn (int $scale, string $column): string => "SUM(CAST(COALESCE(`{$column}`, 0) AS DECIMAL(20,{$scale})))", $columns, $legacyNames), $this->rowsOf($table), true);
        $target = $this->sum(array_map(static fn (string $column): string => "SUM(COALESCE(\"{$column}\", 0))", array_keys($columns)), "\"{$table}\"", false);
        $measurements = [];

        foreach (array_keys($columns) as $index => $column) {
            $measurements[] = new Measurement('money', "{$table}.{$column}", $legacy[$index], $target[$index], $note);
        }

        return $measurements;
    }

    /**
     * A legacy account balance is a cache recalculated in PHP and may have
     * drifted from the sum of transfers. After the conversion it must drift
     * exactly as before, or not at all when the admin chose to recalculate.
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

        // Deleted transfers or accounts shift the sum the balance is compared
        // with, so they are expected to differ and there is nothing to measure.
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

    /** Accounts whose balance differs from the sum of their transfers. */
    private function drifting(string $amount, string $balance): string
    {
        $sums = 'SELECT account, SUM(delta) AS total FROM ('
            ."SELECT destination_id AS account, {$amount} AS delta FROM transfers WHERE destination_id IS NOT NULL "
            ."UNION ALL SELECT origin_id, -{$amount} FROM transfers WHERE origin_id IS NOT NULL"
            .') moves GROUP BY account';

        return "accounts a LEFT JOIN ({$sums}) s ON s.account = a.id WHERE ABS({$balance} - COALESCE(s.total, 0)) >= 0.005";
    }

    /** @return array<string, int> column with decimal places => their count */
    private function decimals(string $table): array
    {
        $columns = [];

        foreach ($this->map->columns($table) as $pair) {
            $scale = $pair->target->scale();

            if ($scale !== null) {
                $columns[$pair->target->name] = $scale;
            }
        }

        return $columns;
    }

    /**
     * Rows of the table the import dropped by decision; null when the protocol lacks it.
     *
     * @param  array<string, array{read: int, written: int, changes: array<string, int>, seconds: float}>  $protocol
     */
    private function dropped(array $protocol, string $table): ?int
    {
        $step = $protocol[$table] ?? null;

        return $step === null ? null : $step['read'] - $step['written'];
    }

    /** The legacy rows a converted table is read from. */
    private function rowsOf(string $table): string
    {
        $condition = $this->map->condition($table);

        return "`{$this->map->source($table)}`".($condition === null ? '' : " WHERE {$condition}");
    }

    /** Ids are summed only when numeric; otherwise the query would fail. */
    private function sumOfIds(string $table): string
    {
        $target = $this->map->target->column($table, 'id');

        return $this->map->legacy->hasId($this->map->source($table)) && $target instanceof TargetColumn && in_array($target->typeName, ['int2', 'int4', 'int8'], true)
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
