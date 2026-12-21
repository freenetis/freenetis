<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\ColumnPair;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Turns a legacy value into text the target type accepts.
 *
 * Deterministic conversions: `tinyint` → `boolean`; `double` → `numeric`
 * rounded to the column's scale; a naive `DATETIME` is Prague time, and in
 * the hour that occurs twice on the return to winter time the first
 * occurrence; a MySQL `TIMESTAMP` is an instant in UTC; a network is
 * built from address and mask (`cidr`); coordinate axes are swapped to
 * (longitude, latitude) for PostGIS.
 *
 * A value that cannot be converted is an error: preflight should have
 * reported it.
 */
final readonly class ValueConverter
{
    private DateTimeZone $utc;

    public function __construct()
    {
        $this->utc = new DateTimeZone('UTC');
    }

    /** @param  array<string, mixed>  $row  the whole row: `cidr` takes the mask from a neighbouring column */
    public function convert(ColumnPair $pair, mixed $value, array $row, bool $swapAxes = true): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($pair->target->typeName) {
            'bool' => $this->boolean($pair, $value),
            'int2', 'int4', 'int8' => $this->whole($pair, $value),
            'numeric' => $this->decimal($pair, $value),
            'text', 'varchar', 'bpchar', 'citext' => is_float($value) ? $this->whole($pair, $value) : $this->text($pair, $value),
            'timestamptz' => $this->instant($pair, $this->text($pair, $value)),
            'cidr' => $this->network($pair, $this->text($pair, $value), $row['netmask'] ?? null),
            'geometry' => 'SRID=4326;'.($swapAxes ? $this->swapped($this->text($pair, $value)) : $this->text($pair, $value)),
            'bytea' => '\x'.bin2hex($this->text($pair, $value)),
            'date', 'timestamp', 'jsonb', 'inet', 'macaddr' => $this->text($pair, $value),
            default => throw $this->unexpected($pair, "typ {$pair->target->type} převod nezná"),
        };
    }

    private function boolean(ColumnPair $pair, mixed $value): string
    {
        return match ($this->text($pair, $value)) {
            '0' => 'f',
            '1' => 't',
            default => throw $this->unexpected($pair, 'hodnota není 0 ani 1'),
        };
    }

    private function whole(ColumnPair $pair, mixed $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return $value;
        }

        throw $this->unexpected($pair, 'hodnota není celé číslo');
    }

    private function decimal(ColumnPair $pair, mixed $value): string
    {
        $scale = $pair->target->scale();

        if ($scale === null || is_int($value)) {
            return $this->text($pair, $value);
        }

        if (! is_numeric($value)) {
            throw $this->unexpected($pair, 'hodnota není číslo');
        }

        return number_format(round((float) $value, $scale), $scale, '.', '');
    }

    /**
     * PHP reads the ambiguous Prague hour as winter time; the decided reading
     * is the first occurrence, an hour earlier when the wall clock reads the
     * same.
     */
    private function instant(ColumnPair $pair, string $value): string
    {
        if ($pair->legacy->dataType === 'timestamp') {
            return (new DateTimeImmutable($value, $this->utc))->format('Y-m-d H:i:sP');
        }

        return self::pragueInstant($value);
    }

    /** A naive legacy `DATETIME`, Prague time, as an instant; the ambiguous hour is its first occurrence. */
    public static function pragueInstant(string $value): string
    {
        $local = new DateTimeImmutable($value, new DateTimeZone('Europe/Prague'));
        $earlier = $local->setTimestamp($local->getTimestamp() - 3600);

        return ($earlier->format('Y-m-d H:i:s') === $local->format('Y-m-d H:i:s') ? $earlier : $local)->format('Y-m-d H:i:sP');
    }

    private function network(ColumnPair $pair, string $address, mixed $mask): string
    {
        if (! is_string($mask) || str_contains($address, '/')) {
            return $address;
        }

        $bits = ip2long($mask);

        if ($bits === false) {
            throw $this->unexpected($pair, 'maska sítě není adresa');
        }

        return $address.'/'.substr_count(decbin($bits), '1');
    }

    /** `POINT(49.5 17.2)` → `POINT(17.2 49.5)`; for lines and polygons every vertex. */
    private function swapped(string $wkt): string
    {
        return (string) preg_replace('/(-?[\d.]+(?:e[-+]?\d+)?) (-?[\d.]+(?:e[-+]?\d+)?)/i', '$2 $1', $wkt);
    }

    private function text(ColumnPair $pair, mixed $value): string
    {
        if (is_string($value) || is_int($value) || is_float($value)) {
            return (string) $value;
        }

        throw $this->unexpected($pair, 'hodnota není text ani číslo');
    }

    private function unexpected(ColumnPair $pair, string $why): ImportFailure
    {
        return new ImportFailure("{$pair->table}.{$pair->name()}: {$why} a preflight to nehlásil.");
    }
}
