<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\ColumnPair;

/** Co se stane s jedním řádkem podle příznaků nálezů, které na něj padly. */
final class RowFates
{
    /**
     * @param  list<Fate>  $fates
     * @param  array<string, mixed>  $row
     * @return list<Fate>
     */
    public static function hit(array $fates, array $row): array
    {
        $hit = [];

        foreach ($fates as $index => $fate) {
            if (in_array($row["__f{$index}"] ?? null, [1, '1'], true)) {
                $hit[] = $fate;
            }
        }

        return $hit;
    }

    /** @param  list<Fate>  $hit */
    public static function deletes(array $hit): bool
    {
        return array_filter($hit, static fn (Fate $fate): bool => $fate->deletes()) !== [];
    }

    /**
     * Do protokolu: u smazaného řádku jen to, co ho smazalo.
     *
     * @param  list<Fate>  $hit
     * @param  array<string, int>  $changes
     */
    public static function count(array $hit, array &$changes): void
    {
        $counted = self::deletes($hit) ? array_filter($hit, static fn (Fate $fate): bool => $fate->deletes()) : $hit;

        foreach ($counted as $fate) {
            $changes[$fate->key()] = ($changes[$fate->key()] ?? 0) + 1;
        }
    }

    /** @param  list<Fate>  $hit */
    public static function keepsRecord(array $hit): bool
    {
        return array_filter($hit, static fn (Fate $fate): bool => $fate->action === 'keep-record') !== [];
    }

    /**
     * Sloupce, u kterých se osy prohazovat nemají (rozhodnutí `swap-back`).
     *
     * Platí pro sloupec nálezu, ne pro celý řádek: tabulka může nést
     * souřadnic víc a prohozené být jen v jednom sloupci.
     *
     * @param  list<Fate>  $hit
     * @return list<string>
     */
    public static function keepsAxes(array $hit): array
    {
        $columns = [];

        foreach ($hit as $fate) {
            if ($fate->action === 'swap-back') {
                array_push($columns, ...$fate->columns());
            }
        }

        return $columns;
    }

    /**
     * @param  list<Fate>  $hit
     * @param  array<string, mixed>  $row
     * @param  array<string, ColumnPair>  $pairs
     * @return array<string, mixed>
     */
    public static function apply(array $hit, array $row, array $pairs): array
    {
        foreach ($hit as $fate) {
            foreach ($fate->columns() as $column) {
                $row[$column] = self::changed($fate, $row[$column] ?? null, $pairs[$column] ?? null);
            }
        }

        return $row;
    }

    private static function changed(Fate $fate, mixed $value, ?ColumnPair $pair): mixed
    {
        return match ($fate->action) {
            Fate::SET_NULL, 'keep-record' => null,
            'set-value' => $fate->value,
            'round' => is_numeric($value) ? round((float) $value) : $value,
            'strip-nul' => is_string($value) ? str_replace("\0", '', $value) : $value,
            'truncate' => is_string($value) ? mb_substr($value, 0, $pair?->target->length() ?? mb_strlen($value)) : $value,
            // `shift-forward` udělá převod času sám: neexistující pražský čas
            // PHP posune na první platný. `swap-back`, `take-disk` a `keep`
            // hodnotu nemění.
            default => $value,
        };
    }
}
