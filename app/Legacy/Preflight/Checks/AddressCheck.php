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
 * Addresses that turn from text into `inet`, `macaddr` and `cidr`, which
 * do not store nonsense.
 *
 * Converted deterministically: an empty string to NULL, and an IPv6
 * address truncated by the legacy `varchar(15)` to NULL, since nobody can
 * rebuild the whole address. Other invalid values stop the conversion.
 */
final class AddressCheck implements Check
{
    /** The width at which the legacy `varchar(15)` cut an address. */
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
     * Told by the value, not the column width: `login_logs` keeps its address
     * in `varchar(45)` since `1.2.0~alpha30`, but rows written before are
     * still cut at fifteen characters.
     *
     * A truncated address is the start of a valid IPv6; only that may become
     * NULL without asking. Fifteen characters that do not start an address
     * (`192.168.10.1:80`) and a cut inside an embedded IPv4
     * (`::ffff:192.168.`) have no deterministic answer and stop the
     * conversion. Only values the target type rejected come here.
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

    /** A network is built from address and mask; the value key is `address/mask`. */
    private function isNetwork(string $value): bool
    {
        [$address, $mask] = array_pad(explode('/', $value, 2), 2, '');

        return AddressFormat::isNetwork($address, $mask);
    }

    /** @return array<string, int> distinct values of the column and how often each occurs */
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

    /** For `cidr` the address with the mask from the neighbouring column, otherwise the value itself. */
    private function value(SchemaMap $map, ColumnPair $pair): string
    {
        $column = ColumnSql::column($pair);

        return $pair->target->typeName === 'cidr' && isset($map->legacy->columns($pair->table)['netmask'])
            ? "CONCAT({$column}, '/', COALESCE(`netmask`, ''))"
            : $column;
    }
}
