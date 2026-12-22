<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\HtmlLayers;

/** What happens to one row, by the finding flags set on it. */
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
     * For a deleted row only what deleted it is counted.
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
     * Columns whose axes must not be swapped (decision `swap-back`). It holds
     * per finding column, not per row: a table may carry several coordinates
     * with only one of them already swapped.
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
            Fate::UNESCAPE => is_string($value) ? HtmlLayers::One->decode($value) : $value,
            Fate::UNESCAPE_ALL => is_string($value) ? HtmlLayers::Many->decode($value) : $value,
            'strip-nul' => is_string($value) ? str_replace("\0", '', $value) : $value,
            'truncate' => is_string($value) ? mb_substr($value, 0, $pair?->target->length() ?? mb_strlen($value)) : $value,
            // `shift-forward` is done by the time conversion itself: PHP moves a
            // non-existent Prague time to the first valid one. `swap-back`,
            // `take-disk` and `keep` leave the value alone.
            default => $value,
        };
    }
}
