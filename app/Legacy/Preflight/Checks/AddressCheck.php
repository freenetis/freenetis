<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * Adresy, které se z textu stávají `inet`, `macaddr` a `cidr` (5.8) — a ty
 * nesmysl neuloží.
 *
 * Deterministicky se převádí: prázdný řetězec na NULL, a IPv6 uříznutá
 * starým `varchar(15)` na NULL — celou adresu už z ní nikdo nesestaví.
 * Ostatní neplatné hodnoty převod zastaví.
 */
final class AddressCheck implements Check
{
    /** Šířka, na které stará `varchar(15)` adresu uřízla. */
    private const int CUT_AT = 15;

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! in_array($pair->target->typeName, ['inet', 'macaddr', 'cidr'], true)) {
                continue;
            }

            $empty = ColumnSql::emptyString($map, $pair);

            if ($empty instanceof Finding) {
                yield $empty;
            }

            yield from $this->invalid($map, $pair);
        }
    }

    /** @return iterable<Finding> */
    private function invalid(SchemaMap $map, ColumnPair $pair): iterable
    {
        $truncated = [];
        $invalid = [];

        foreach ($this->values($map, $pair) as $value => $count) {
            if ($this->isValid($pair, $value)) {
                continue;
            }

            $this->isTruncatedIpv6($pair, $value)
                ? $truncated[$value] = $count
                : $invalid[$value] = $count;
        }

        if ($truncated !== []) {
            yield $pair->target->nullable
                ? $this->finding($map, $pair, $truncated, 'value.truncated_ipv6', Severity::Info, 'IPv6 uříznutá na 15 znaků — celá adresa se z ní sestavit nedá, převede se na NULL.')
                : $this->finding($map, $pair, $truncated, 'value.truncated_ipv6', Severity::Blocker, 'IPv6 uříznutá na 15 znaků ve sloupci, který vyžaduje hodnotu — celá adresa se z ní sestavit nedá.');
        }

        if ($invalid !== []) {
            yield $this->finding($map, $pair, $invalid, 'value.invalid_address', Severity::Blocker, 'Hodnota, kterou cílový typ adresy nepřijme.');
        }
    }

    /**
     * Pozná se z hodnoty, ne ze šířky sloupce: `login_logs` svou adresu od
     * `1.2.0~alpha30` drží ve `varchar(45)`, ale řádky zapsané do té doby
     * jsou pořád uříznuté na patnácti znacích.
     *
     * Uříznutá adresa je **začátek platné IPv6** — jen to se smí převést na
     * NULL bez dotazu. Patnáct znaků, které začátkem adresy nejsou
     * (`192.168.10.1:80`), i uříznutí, které skončilo uvnitř vložené IPv4
     * (`::ffff:192.168.`), deterministickou odpověď nemají a převod je
     * zastaví. Hodnota sem přichází jen taková, kterou cílový typ odmítl.
     */
    private function isTruncatedIpv6(ColumnPair $pair, string $value): bool
    {
        return $pair->target->typeName === 'inet'
            && strlen($value) === self::CUT_AT
            && AddressFormat::isIpv6Prefix($value);
    }

    private function isValid(ColumnPair $pair, string $value): bool
    {
        return match ($pair->target->typeName) {
            'macaddr' => AddressFormat::isMac($value),
            'cidr' => $this->isNetwork($value),
            default => AddressFormat::isIp($value),
        };
    }

    /** Síť se skládá z adresy a masky — klíč hodnoty je `adresa/maska`. */
    private function isNetwork(string $value): bool
    {
        [$address, $mask] = array_pad(explode('/', $value, 2), 2, '');

        return AddressFormat::isNetwork($address, $mask);
    }

    /** @return array<string, int> různé hodnoty sloupce a kolikrát se opakují */
    private function values(SchemaMap $map, ColumnPair $pair): array
    {
        $column = ColumnSql::column($pair);
        $value = $this->value($map, $pair);

        $rows = $map->legacy->connection()->select(
            "SELECT {$value} AS v, COUNT(*) AS c FROM `{$pair->table}` WHERE {$column} IS NOT NULL AND {$column} <> '' GROUP BY {$value}",
        );

        $values = [];

        foreach ($rows as $row) {
            if (is_object($row) && is_scalar($row->v ?? null) && is_numeric($row->c ?? null)) {
                $values[(string) $row->v] = (int) $row->c;
            }
        }

        return $values;
    }

    /** @param  array<string, int>  $values */
    private function finding(SchemaMap $map, ColumnPair $pair, array $values, string $code, Severity $severity, string $message): Finding
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $where = $this->value($map, $pair)." IN ({$placeholders})";
        $bindings = array_map(strval(...), array_keys($values));

        return new Finding(
            $code,
            $severity,
            $message,
            $pair->table,
            $pair->name(),
            array_sum($values),
            Sample::ids($map, $pair->table, $where, $bindings),
            rows: new Rows($where, $bindings),
        );
    }

    /** Co se ověřuje: u `cidr` adresa i maska ze sousedního sloupce, jinak hodnota sama. */
    private function value(SchemaMap $map, ColumnPair $pair): string
    {
        $column = ColumnSql::column($pair);

        return $pair->target->typeName === 'cidr' && isset($map->legacy->columns($pair->table)['netmask'])
            ? "CONCAT({$column}, '/', COALESCE(`netmask`, ''))"
            : $column;
    }
}
